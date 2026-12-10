<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\dt2\_24078;
use Bga\Games\doomtown\cards\dt2\_24216;
use Bga\Games\doomtown\cards\dt2\actions\Action_24216;
use Bga\Games\doomtown\cards\Goods;

/**
 * Mugging (_24216) — hand Action Job + Actin' merge + unopposed success.
 */
class _24216_Test extends TestCase
{
    public function name(): string
    {
        return '_24216 Mugging';
    }

    private function game(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->globals->set(Game::PASS_COUNT, 0);
        $game->globals->set(Game::CHOSEN_ACTION, '');
        $game->globals->set(Game::JOB_ACTIVE, 0);
        $game->globals->set(Game::JOB_SUCCESS, 0);
        $game->globals->set(Game::JOB_ACTION_ID, '');
        $game->globals->set(Game::JOB_CARD_ID, 0);
        $game->globals->set(Game::JOB_LEADER_ID, 0);
        $game->globals->set(Game::JOB_LEADER_PLAYER_ID, 0);
        $game->globals->set(Game::JOB_MARK_ID, 0);
        $game->globals->set(Game::JOB_MARK_LOCATION, '');
        $game->globals->set(Game::JOB_FORM_STEP, 0);
        $game->globals->set(Game::JOB_FORMING_SIDE, '');
        $game->globals->set(Game::JOB_LEADER_POSSE, '[]');
        $game->globals->set(Game::JOB_MARK_POSSE, '[]');
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];
        $game->players[1]['player_stash'] = 5;
        $game->players[2]['player_stash'] = 5;

        return $game;
    }

    private function putDude(
        FrameworkActionsGame $game,
        string $code,
        int $playerId,
        string $location
    ): \Bga\Games\doomtown\cards\Dude {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::instanceOf(\Bga\Games\doomtown\cards\Dude::class, $dude, 'dude');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function putMuggingInHand(FrameworkActionsGame $game, int $playerId): _24216
    {
        $hand = $game->getPlayerHandName($playerId);
        $card = $game->createCardInLocation('24216', $hand, $playerId, $playerId);
        Assert::instanceOf(_24216::class, $card, 'mugging');
        $game->world->addCardToWorld($card);

        return $card;
    }

    private function actionOf(_24216 $card): Action_24216
    {
        foreach ($card->getActions() as $action) {
            if ($action instanceof Action_24216) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24216 missing');
        throw new \RuntimeException('unreachable');
    }

    public function tests(): array
    {
        return [
            'Hand Action unavailable without opposing Dude' => function () {
                $game = $this->game();
                $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $mugging = $this->putMuggingInHand($game, 1);

                Assert::false(
                    $this->actionOf($mugging)->isAvailableToPlayer(1, $game),
                    'no mark'
                );
            },

            // WHY: Rulebook has no glossary entry for "opposing"; it only speaks of "your
            // opponents' dudes". Opposing = controlled by another player, in play.
            'Hand Action unavailable when the only other Dude is not in play' => function () {
                $game = $this->game();
                $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $game->createCardInLocation('24078', $game->getPlayerHandName(2), 2, 2);
                $mugging = $this->putMuggingInHand($game, 1);

                Assert::false(
                    $this->actionOf($mugging)->isAvailableToPlayer(1, $game),
                    'hand dude is not a mark'
                );
            },

            'Opposing means opponent-controlled, not opponent-owned' => function () {
                $game = $this->game();
                $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                // Owned by P1 but controlled by P2 => opposing P1.
                $stolen = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $stolen->ControllerId = 2;
                $game->updateCardObjectInDb($stolen);
                $mugging = $this->putMuggingInHand($game, 1);

                Assert::true(
                    $this->actionOf($mugging)->isAvailableToPlayer(1, $game),
                    'opponent-controlled dude is opposing'
                );
                Assert::same(
                    [$stolen->Id],
                    array_map(static fn($d) => $d->Id, $game->getOpposingDudesForPlayer(1)),
                    'only controlled-by-opponent'
                );

                // Owned by P2 but controlled by P1 => not opposing P1.
                $game2 = $this->game();
                $this->putDude($game2, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $lent = $this->putDude($game2, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $lent->ControllerId = 1;
                $game2->updateCardObjectInDb($lent);
                $mugging2 = $this->putMuggingInHand($game2, 1);

                Assert::false(
                    $this->actionOf($mugging2)->isAvailableToPlayer(1, $game2),
                    'own-controlled dude is not opposing'
                );
            },

            'Hand Action unavailable without an unbooted leader' => function () {
                $game = $this->game();
                $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $leader->Booted = true;
                $game->updateCardObjectInDb($leader);
                $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $mugging = $this->putMuggingInHand($game, 1);

                Assert::false(
                    $this->actionOf($mugging)->isAvailableToPlayer(1, $game),
                    'no unbooted leader'
                );
            },

            'actHighNoonActinChosen rejects Mugging without opposing Dude' => function () {
                $game = $this->game();
                $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $mugging = $this->putMuggingInHand($game, 1);

                Assert::throws(
                    fn() => $game->actHighNoonActinChosen($this->actionOf($mugging)->Id),
                    'That Action is not available',
                    'rejected without mark'
                );
                Assert::same([], $game->gamestate->transitions, 'no transition');
            },

            'Hand Action unavailable when unaffordable' => function () {
                $game = $this->game();
                $game->players[1]['player_stash'] = 0;
                // Cost 0 still affordable — bump Cost for this check.
                $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $mugging = $this->putMuggingInHand($game, 1);
                $mugging->Cost = 3;
                $game->updateCardObjectInDb($mugging);

                Assert::false(
                    $this->actionOf($game->getCardObjectFromDb($mugging->Id))->isAvailableToPlayer(1, $game),
                    'unaffordable'
                );
            },

            'Actin merges hand Mugging when affordable with leader and mark' => function () {
                $game = $this->game();
                $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $mugging = $this->putMuggingInHand($game, 1);

                $found = $game->getAvailableNoonActionsForPlayer(1);
                $ids = array_map(static fn($e) => $e['action']->Id, $found);
                Assert::true(
                    in_array($this->actionOf($mugging)->Id, $ids, true),
                    'mugging in actin'
                );

                $args = $game->argHighNoon();
                Assert::true($args['canActin'] === true, 'canActin');
            },

            'actHighNoonActinChosen hand Job enters chooseLeader' => function () {
                $game = $this->game();
                $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $mugging = $this->putMuggingInHand($game, 1);
                $action = $this->actionOf($mugging);

                $game->actHighNoonActinChosen($action->Id);

                Assert::same(['chooseLeader'], $game->gamestate->transitions, 'chooseLeader');
                Assert::same($action->Id, (string) $game->globals->get(Game::CHOSEN_ACTION, ''), 'chosen');
                Assert::same($mugging->Id, (int) $game->globals->get(Game::JOB_CARD_ID, 0), 'job card');
            },

            // WHY: Client paints the white "being played" highlight on the hand card from
            // this arg while the card is still in hand (before pay+announce discards it).
            'argHighNoonInHandActionChooseLeader exposes Mugging card id for hand highlight' => function () {
                $game = $this->game();
                $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $mugging = $this->putMuggingInHand($game, 1);
                $action = $this->actionOf($mugging);

                $game->actHighNoonActinChosen($action->Id);
                $args = $game->argHighNoonInHandActionChooseLeader();

                Assert::same($mugging->Id, $args['cardId'], 'cardId is the hand Mugging');
                Assert::same([$leader->Id], $args['leaderIds'], 'leaders');
                Assert::same(
                    $game->getPlayerHandName(1),
                    $game->getCardObjectFromDb($mugging->Id)->Location,
                    'still in hand while choosing'
                );
            },

            // WHY: No highNoonInHandActionPay seat — Confirm on leader pays+triggers inline.
            'actSelectInHandActionLeader pays announces Uses and transitions to 24216' => function () {
                $game = $this->game();
                $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $mugging = $this->putMuggingInHand($game, 1);
                $action = $this->actionOf($mugging);

                $game->globals->set(Game::CHOSEN_ACTION, $action->Id);
                $game->globals->set(Game::JOB_CARD_ID, $mugging->Id);
                $game->globals->set(Game::JOB_ACTION_ID, $action->Id);

                $game->actSelectInHandActionLeader($leader->Id);

                Assert::same($leader->Id, (int) $game->globals->get(Game::JOB_LEADER_ID, 0), 'leader');
                // WHY: Used is set on announce, then cleared when the card is discarded
                // (a discarded Action must not come back from a reshuffle already Used).
                Assert::false(
                    $this->actionOf($game->getCardObjectFromDb($mugging->Id))->Used,
                    'Used cleared by discard'
                );
                $usedFlags = array_map(
                    static fn(array $n): bool => (bool) ($n['args']['used'] ?? false),
                    $game->notifsOfType('actionUsed')
                );
                Assert::same([true, false], $usedFlags, 'actionUsed true then false');
                Assert::count(1, $game->notifsOfType('actionCardPlayed'), 'announce');
                Assert::true(
                    in_array('24216', $game->gamestate->transitions, true),
                    'to mark GameState'
                );

                // DT2e 4.8: played from hand on announce → owner's discard once paid.
                Assert::same(
                    $game->getPlayerDiscardName(1),
                    $game->getCardObjectFromDb($mugging->Id)->Location,
                    'Mugging in discard after pay+announce'
                );
                $discarded = $game->notifsOfType('cardDiscardedFromHand');
                Assert::count(1, $discarded, 'discard notify');
                Assert::same($mugging->Id, (int) ($discarded[0]['args']['card_id'] ?? 0), 'discard card id');
                Assert::contains('discards', $discarded[0]['message'], 'discard is logged');
                Assert::contains('${card_inject_code}', $discarded[0]['message'], 'card badge in log');
                Assert::same($mugging->getInjectCode(), $discarded[0]['args']['card_inject_code'], 'inject code');
                $types = ['actionCardPlayed', 'jobAnnounced', 'jobLeaderChosen', 'cardDiscardedFromHand'];
                Assert::same(
                    $types,
                    array_values(array_filter(
                        array_map(static fn(array $n): string => (string) $n['type'], $game->notify->messages),
                        static fn(string $t): bool => in_array($t, $types, true)
                    )),
                    'discard follows announce'
                );
                Assert::same(
                    $mugging->Id,
                    (int) $game->globals->get(Game::JOB_CARD_ID, 0),
                    'Job still tracks the discarded card'
                );
            },

            'actSelectInHandActionLeader deducts Ghost Rock cost' => function () {
                $game = $this->game();
                $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $mugging = $this->putMuggingInHand($game, 1);
                $mugging->Cost = 2;
                $game->updateCardObjectInDb($mugging);
                $action = $this->actionOf($game->getCardObjectFromDb($mugging->Id));

                $game->globals->set(Game::CHOSEN_ACTION, $action->Id);
                $game->globals->set(Game::JOB_CARD_ID, $mugging->Id);
                $game->globals->set(Game::JOB_ACTION_ID, $action->Id);
                $game->players[1]['player_stash'] = 5;

                $game->actSelectInHandActionLeader($leader->Id);

                Assert::same(3, (int) $game->players[1]['player_stash'], 'stash after pay');
                $played = $game->notifsOfType('actionCardPlayed');
                Assert::count(1, $played, 'announce');
                Assert::same(2, (int) ($played[0]['args']['cost'] ?? -1), 'cost in notif');
                Assert::same(3, (int) ($played[0]['args']['stash'] ?? -1), 'stash in notif');
            },

            // WHY: Leader is table-visible — log line + client icon notify at the pick.
            'actSelectInHandActionLeader announces the Job leader in the log' => function () {
                $game = $this->game();
                $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $mugging = $this->putMuggingInHand($game, 1);
                $action = $this->actionOf($mugging);

                $game->globals->set(Game::CHOSEN_ACTION, $action->Id);
                $game->globals->set(Game::JOB_CARD_ID, $mugging->Id);
                $game->globals->set(Game::JOB_ACTION_ID, $action->Id);

                $game->actSelectInHandActionLeader($leader->Id);

                $chosen = $game->notifsOfType('jobLeaderChosen');
                Assert::count(1, $chosen, 'one leader notify');
                Assert::same($leader->Id, (int) ($chosen[0]['args']['leader_dude_id'] ?? 0), 'leader id');
                Assert::same($leader->Id, (int) ($chosen[0]['args']['card_id'] ?? 0), 'card id');
                Assert::same(
                    $leader->getInjectCode(),
                    $chosen[0]['args']['card_inject_code'] ?? '',
                    'inject code badge'
                );
                Assert::same(
                    $mugging->getInjectCode(),
                    $chosen[0]['args']['job_inject_code'] ?? '',
                    'job inject code'
                );
                Assert::true(
                    str_contains((string) $chosen[0]['message'], '${card_inject_code}')
                    && str_contains((string) $chosen[0]['message'], 'lead'),
                    'log mentions leader via inject code'
                );
                Assert::same(
                    $leader->Id,
                    (int) ($chosen[0]['args']['card']['id'] ?? 0),
                    'card props hydrated for opponents'
                );
            },

            // WHY: DT2e Jobs step 1 — the table must see the job announced (log) and
            // cards must be able to react (EventJobAnnounced) before mark/posse steps.
            'actSelectInHandActionLeader logs the job announce once, before the leader line' => function () {
                $game = $this->game();
                $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $mugging = $this->putMuggingInHand($game, 1);
                $action = $this->actionOf($mugging);

                $game->globals->set(Game::CHOSEN_ACTION, $action->Id);
                $game->globals->set(Game::JOB_CARD_ID, $mugging->Id);
                $game->globals->set(Game::JOB_ACTION_ID, $action->Id);

                $game->actSelectInHandActionLeader($leader->Id);

                $announced = $game->notifsOfType('jobAnnounced');
                Assert::count(1, $announced, 'one announce notify');
                $args = $announced[0]['args'] ?? [];
                Assert::true(
                    str_contains((string) $announced[0]['message'], 'announces the job')
                    && str_contains((string) $announced[0]['message'], '${job_inject_code}'),
                    'log copy uses job inject code'
                );
                Assert::same($mugging->getInjectCode(), $args['job_inject_code'] ?? '', 'badge');
                Assert::same($mugging->Id, (int) ($args['card_id'] ?? 0), 'card id');
                Assert::same($mugging->Id, (int) ($args['card']['id'] ?? 0), 'hover hydrated');
                Assert::same($leader->Id, (int) ($args['leader_dude_id'] ?? 0), 'leader id');
                Assert::same($action->Id, (string) ($args['action_id'] ?? ''), 'action id');

                // "plays Mugging" would duplicate the announce line — played notify stays silent.
                $played = $game->notifsOfType('actionCardPlayed');
                Assert::count(1, $played, 'animation notify still sent');
                Assert::same('', (string) $played[0]['message'], 'no duplicate plays line');

                $order = array_map(
                    static fn(array $n): string => (string) $n['type'],
                    array_values(array_filter(
                        $game->notify->messages,
                        static fn(array $n): bool => in_array(
                            $n['type'],
                            ['actionCardPlayed', 'jobAnnounced', 'jobLeaderChosen'],
                            true
                        )
                    ))
                );
                Assert::same(['actionCardPlayed', 'jobAnnounced', 'jobLeaderChosen'], $order, 'log order');
            },

            'actSelectInHandActionLeader runs EventJobAnnounced before the mark transition' => function () {
                $game = $this->game();
                $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $mugging = $this->putMuggingInHand($game, 1);
                $action = $this->actionOf($mugging);

                $spy = new class extends \Bga\Games\doomtown\cards\Dude {
                    /** @var list<object> */
                    public array $seen = [];

                    public function __construct()
                    {
                        parent::__construct();
                    }

                    public function handleEvent(\Bga\Games\doomtown\world\events\Event $event): void
                    {
                        parent::handleEvent($event);
                        $this->seen[] = $event;
                    }
                };
                $spy->Id = 999001;
                // WHY: build first — an unbuilt world wipes ad-hoc cards on first queueEvent.
                $game->world->buildWorld();
                $game->world->addCardToWorld($spy);

                $game->globals->set(Game::CHOSEN_ACTION, $action->Id);
                $game->globals->set(Game::JOB_CARD_ID, $mugging->Id);
                $game->globals->set(Game::JOB_ACTION_ID, $action->Id);

                $game->actSelectInHandActionLeader($leader->Id);

                $names = array_map(
                    static fn(object $e): string => (new \ReflectionClass($e))->getShortName(),
                    $spy->seen
                );
                $jobAt = array_search('EventJobAnnounced', $names, true);
                $triggeredAt = array_search('EventActionTriggered', $names, true);
                Assert::true($jobAt !== false, 'EventJobAnnounced ran');
                Assert::true($triggeredAt !== false && $jobAt < $triggeredAt, 'before ActionTriggered');

                /** @var \Bga\Games\doomtown\world\events\EventJobAnnounced $event */
                $event = $spy->seen[$jobAt];
                Assert::same(1, $event->playerId, 'player');
                Assert::same($leader->Id, $event->leaderId, 'leader');
                Assert::same($mugging->Id, $event->cardId, 'card');
                Assert::same($action->Id, $event->actionId, 'action');
                Assert::true(in_array('24216', $game->gamestate->transitions, true), 'still reaches mark state');
            },

            'announceJobLeader without a job card uses the plain log line' => function () {
                $game = $this->game();
                $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);

                $game->announceJobLeader($leader, 1);

                $chosen = $game->notifsOfType('jobLeaderChosen');
                Assert::count(1, $chosen, 'notify');
                Assert::false(isset($chosen[0]['args']['job_inject_code']), 'no job badge');
                Assert::true(
                    str_contains((string) $chosen[0]['message'], 'lead the job'),
                    'plain job copy'
                );
            },

            'clearJobState notifies jobLeaderCleared only when a leader was set' => function () {
                $game = $this->game();
                $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);

                $game->clearJobState();
                Assert::count(0, $game->notifsOfType('jobLeaderCleared'), 'no leader, no notify');

                $game->globals->set(Game::JOB_LEADER_ID, $leader->Id);
                $game->clearJobState();

                $cleared = $game->notifsOfType('jobLeaderCleared');
                Assert::count(1, $cleared, 'cleared notify');
                Assert::same($leader->Id, (int) ($cleared[0]['args']['leader_dude_id'] ?? 0), 'old leader');
                Assert::same(0, (int) $game->globals->get(Game::JOB_LEADER_ID, -1), 'leader reset');
            },

            'resolveSelectMark stores the mark and announces the crosshair icon' => function () {
                $game = $this->game();
                $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24085', 2, Game::LOCATION_TOWN_SQUARE);
                $mugging = $this->putMuggingInHand($game, 1);
                $action = $this->actionOf($mugging);

                $action->resolveSelectMark($game, $mark->Id);

                Assert::same($mark->Id, (int) $game->globals->get(Game::JOB_MARK_ID, 0), 'mark stored');
                $chosen = $game->notifsOfType('jobMarkChosen');
                Assert::count(1, $chosen, 'one icon notify');
                Assert::same($mark->Id, (int) ($chosen[0]['args']['mark_dude_id'] ?? 0), 'marked dude id');
                Assert::same($mark->Id, (int) ($chosen[0]['args']['card']['id'] ?? 0), 'hover props hydrated');
                Assert::same('', (string) $chosen[0]['message'], 'icon notify is silent; the card logs the mark');
                Assert::same($mark->Id, (int) ($game->getAllDatas()['jobMarkId'] ?? 0), 'reconnect gamedatas');
            },

            'resolveSelectMark rejects an illegal mark without painting an icon' => function () {
                $game = $this->game();
                $own = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $mugging = $this->putMuggingInHand($game, 1);
                $action = $this->actionOf($mugging);

                Assert::throws(
                    fn() => $action->resolveSelectMark($game, $own->Id),
                    'not a legal mark',
                    'own dude rejected'
                );
                Assert::count(0, $game->notifsOfType('jobMarkChosen'), 'no icon');
                Assert::same(0, (int) $game->globals->get(Game::JOB_MARK_ID, -1), 'no mark stored');
            },

            'clearJobState notifies jobMarkCleared only when a mark was set' => function () {
                $game = $this->game();
                $mark = $this->putDude($game, '24085', 2, Game::LOCATION_TOWN_SQUARE);

                $game->clearJobState();
                Assert::count(0, $game->notifsOfType('jobMarkCleared'), 'no mark, no notify');

                $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
                $game->clearJobState();

                $cleared = $game->notifsOfType('jobMarkCleared');
                Assert::count(1, $cleared, 'cleared notify');
                Assert::same($mark->Id, (int) ($cleared[0]['args']['mark_dude_id'] ?? 0), 'old mark');
                Assert::same(0, (int) $game->globals->get(Game::JOB_MARK_ID, -1), 'mark reset');
            },

            'Unopposed Job success sends mark home booted and discards Action' => function () {
                $game = $this->game();
                $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24085', 2, Game::LOCATION_TOWN_SQUARE);
                $mugging = $this->putMuggingInHand($game, 1);
                $action = $this->actionOf($mugging);

                $game->globals->set(Game::CHOSEN_ACTION, $action->Id);
                $game->globals->set(Game::JOB_CARD_ID, $mugging->Id);
                $game->globals->set(Game::JOB_ACTION_ID, $action->Id);
                $game->globals->set(Game::JOB_LEADER_ID, $leader->Id);
                $game->globals->set(Game::JOB_LEADER_PLAYER_ID, 1);
                $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
                $game->globals->set(Game::JOB_MARK_LOCATION, $mark->Location);
                $game->globals->set(Game::JOB_ACTIVE, 1);
                $game->globals->set(Game::JOB_SUCCESS, 1);
                $game->globals->set(Game::JOB_LEADER_POSSE, json_encode([$leader->Id]));
                $game->globals->set(Game::JOB_MARK_POSSE, '[]');

                // Mark Used as leader Confirm (pay+trigger) would.
                $game->world->addCardToWorld($mugging);
                $action->setUsed($game, true);
                $game->world->runEvents(true);

                $action->resolveJobSuccess($game);

                $markAfter = $game->getCardObjectFromDb($mark->Id);
                Assert::true($markAfter->Booted, 'mark booted');
                Assert::same($game->getPlayerHomeName(2), $markAfter->Location, 'mark home');

                $muggingAfter = $game->getCardObjectFromDb($mugging->Id);
                // WHY: Discard happens at announce+pay (actSelectInHandActionLeader), not at
                // resolution — this test skips that step, so the card must stay put here.
                Assert::same(
                    $game->getPlayerHandName(1),
                    $muggingAfter->Location,
                    'resolution does not discard (announce already did)'
                );
                Assert::same(0, (int) $game->globals->get(Game::JOB_CARD_ID, -1), 'job state cleared');
                Assert::true($action->Used || $this->actionOf($muggingAfter)->Used, 'used');
            },

            'Boot up to two attachments on mark' => function () {
                $game = $this->game();
                $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24085', 2, Game::LOCATION_TOWN_SQUARE);
                $mugging = $this->putMuggingInHand($game, 1);
                $action = $this->actionOf($mugging);

                $goods = $game->createCardInLocation(
                    '24153',
                    $game->getDudeAttachmentLocationName($mark->Id),
                    2,
                    2
                );
                Assert::instanceOf(Goods::class, $goods, 'goods');
                $goods->Booted = false;
                $game->updateCardObjectInDb($goods);
                $game->world->addCardToWorld($goods);

                $game->globals->set(Game::JOB_CARD_ID, $mugging->Id);
                $game->globals->set(Game::JOB_ACTION_ID, $action->Id);
                $game->globals->set(Game::JOB_LEADER_ID, $leader->Id);
                $game->globals->set(Game::JOB_LEADER_PLAYER_ID, 1);
                $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
                $game->globals->set(Game::JOB_MARK_LOCATION, $mark->Location);
                $game->gamestate->transitions = ['formLeaderPosse' => 242];

                $action->resolveBootAttachments($game, [$goods->Id]);

                $goodsAfter = $game->getCardObjectFromDb($goods->Id);
                Assert::true($goodsAfter->Booted, 'goods booted');
                Assert::same(1, (int) $game->globals->get(Game::JOB_ACTIVE, 0), 'job active');
            },

            'Success aces booted attachments into the owner Boot Hill with cardAced notifies' => function () {
                $game = $this->game();
                $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24085', 2, Game::LOCATION_TOWN_SQUARE);
                $mugging = $this->putMuggingInHand($game, 1);
                $action = $this->actionOf($mugging);

                $goods = $game->createCardInLocation(
                    '24153',
                    $game->getDudeAttachmentLocationName($mark->Id),
                    2,
                    2
                );
                Assert::instanceOf(Goods::class, $goods, 'goods');
                $goods->Booted = true;
                $game->updateCardObjectInDb($goods);
                $game->world->addCardToWorld($goods);

                $game->globals->set(Game::JOB_CARD_ID, $mugging->Id);
                $game->globals->set(Game::JOB_ACTION_ID, $action->Id);
                $game->globals->set(Game::JOB_LEADER_ID, $leader->Id);
                $game->globals->set(Game::JOB_LEADER_PLAYER_ID, 1);
                $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
                $game->globals->set(Game::JOB_MARK_LOCATION, $mark->Location);
                $game->globals->set(Game::JOB_ACTIVE, 1);
                $game->globals->set(Game::JOB_SUCCESS, 1);

                $action->resolveAceAttachments($game, [$goods->Id]);

                $after = $game->getCardObjectFromDb($goods->Id);
                Assert::same($game->getPlayerBootHillName(2), $after->Location, 'in owner Boot Hill');

                $notifs = $game->notifsOfType('cardAced');
                Assert::count(1, $notifs, 'one cardAced notify');
                $args = $notifs[0]['args'];
                Assert::same((int) $goods->Id, (int) $args['card_id'], 'card id');
                // Acting player (1) differs from owner (2): client needs owner for the pile icon.
                Assert::same(1, (int) $args['player_id'], 'acting player');
                Assert::same(2, (int) $args['owner_id'], 'Boot Hill owner');
                Assert::true(isset($args['card']['id']), 'card payload for flight animation');
                Assert::count(1, $args['bootHill'], 'Boot Hill payload');
            },

            'Same-location form skips empty windows to step 4 for spare Dude' => function () {
                $game = $this->game();
                $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $spare = $this->putDude($game, '24085', 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24070', 2, Game::LOCATION_TOWN_SQUARE);
                $game->globals->set(Game::JOB_LEADER_ID, $leader->Id);
                $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
                $game->globals->set(Game::JOB_MARK_LOCATION, $mark->Location);
                $game->gamestate->transitions = [];

                $game->beginJobAfterMarkEffects();

                Assert::same(4, (int) $game->globals->get(Game::JOB_FORM_STEP, 0), 'step 4');
                Assert::true(
                    in_array('formLeaderPosse', $game->gamestate->transitions, true),
                    'formLeaderPosse'
                );
                $ids = array_map(
                    static fn($c) => $c['dudeId'],
                    $game->getJobLeaderJoinCandidates(1)
                );
                Assert::true(in_array($spare->Id, $ids, true), 'spare joinable unbooted');
                Assert::false(
                    ($game->getJobLeaderJoinCandidates(1)[0]['needsBoot'] ?? true),
                    'step 4 no boot'
                );
            },

            'Same-location form with only leader skips to mark oppose' => function () {
                $game = $this->game();
                $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24085', 2, Game::LOCATION_TOWN_SQUARE);
                $game->globals->set(Game::JOB_LEADER_ID, $leader->Id);
                $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
                $game->globals->set(Game::JOB_MARK_LOCATION, $mark->Location);
                $game->gamestate->transitions = [];

                $game->beginJobAfterMarkEffects();

                Assert::true(
                    in_array('formMarkPosse', $game->gamestate->transitions, true),
                    'formMarkPosse'
                );
                Assert::same('mark', (string) $game->globals->get(Game::JOB_FORMING_SIDE, ''), 'mark side');
                Assert::same(2, $game->activePlayerId, 'mark player active');
            },

            'Done advances past empty windows without re-entering empties' => function () {
                $game = $this->game();
                $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $home = $game->getPlayerHomeName(1);
                $adjacent = $this->putDude($game, '24085', 1, $home);
                $mark = $this->putDude($game, '24070', 2, Game::LOCATION_TOWN_SQUARE);
                $game->globals->set(Game::JOB_LEADER_ID, $leader->Id);
                $game->globals->set(Game::JOB_LEADER_PLAYER_ID, 1);
                $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
                $game->globals->set(Game::JOB_MARK_LOCATION, $mark->Location);
                $game->globals->set(Game::JOB_ACTIVE, 1);
                $game->globals->set(Game::JOB_FORMING_SIDE, 'leader');
                $game->globals->set(Game::JOB_LEADER_POSSE, json_encode([$leader->Id]));
                // Landed on step 2 (adjacent) after begin settle; Done without joining.
                $game->globals->set(Game::JOB_FORM_STEP, 2);
                $game->gamestate->transitions = [];
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;

                $game->actDoneFormingJobPosse();

                // After step 2: move to mark, step 3 (adjacent to mark = home) still has adjacent.
                Assert::same(3, (int) $game->globals->get(Game::JOB_FORM_STEP, 0), 'step 3');
                Assert::true(
                    in_array('continue', $game->gamestate->transitions, true),
                    'continue'
                );
                $ids = array_map(
                    static fn($c) => $c['dudeId'],
                    $game->getJobLeaderJoinCandidates(1)
                );
                Assert::true(in_array($adjacent->Id, $ids, true), 'still joinable at step 3');
            },

            'argJobFormLeaderPosse exposes step prompt' => function () {
                $game = $this->game();
                $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24085', 2, Game::LOCATION_TOWN_SQUARE);
                $game->globals->set(Game::JOB_LEADER_ID, $leader->Id);
                $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
                $game->globals->set(Game::JOB_MARK_LOCATION, $mark->Location);
                $game->globals->set(Game::JOB_FORM_STEP, 2);
                $game->globals->set(Game::JOB_LEADER_POSSE, json_encode([$leader->Id]));

                $args = $game->argJobFormLeaderPosse();
                Assert::same(2, $args['step'], 'step');
                Assert::true(isset($args['job_form_prompt']), 'prompt');
                Assert::true(
                    is_array($args['i18n'] ?? null) && in_array('job_form_prompt', $args['i18n'], true),
                    'i18n prompt'
                );
            },

            'Step 1 excludes co-located Dudes when mark shares leader location' => function () {
                $game = $this->game();
                $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $spare = $this->putDude($game, '24085', 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24070', 2, Game::LOCATION_TOWN_SQUARE);
                $game->globals->set(Game::JOB_LEADER_ID, $leader->Id);
                $game->globals->set(Game::JOB_MARK_LOCATION, $mark->Location);
                $game->globals->set(Game::JOB_FORM_STEP, 1);
                $game->globals->set(Game::JOB_LEADER_POSSE, json_encode([$leader->Id]));

                $ids = array_map(
                    static fn($c) => $c['dudeId'],
                    $game->getJobLeaderJoinCandidates(1)
                );
                Assert::false(in_array($spare->Id, $ids, true), 'not step 1');
            },

            'Opposed job shootoutStarted + client state mark job panel' => function () {
                $game = $this->game();
                $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24085', 2, Game::LOCATION_TOWN_SQUARE);
                $mugging = $this->putMuggingInHand($game, 1);
                $action = $this->actionOf($mugging);

                $game->globals->set(Game::JOB_ACTIVE, 1);
                $game->globals->set(Game::JOB_CARD_ID, $mugging->Id);
                $game->globals->set(Game::JOB_ACTION_ID, $action->Id);
                $game->globals->set(Game::JOB_LEADER_ID, $leader->Id);
                $game->globals->set(Game::JOB_LEADER_PLAYER_ID, 1);
                $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
                $game->globals->set(Game::JOB_MARK_PLAYER_ID, 2);
                $game->globals->set(Game::JOB_MARK_LOCATION, $mark->Location);
                $game->globals->set(Game::JOB_LEADER_POSSE, json_encode([$leader->Id]));
                $game->globals->set(Game::JOB_MARK_POSSE, json_encode([$mark->Id]));
                $game->gamestate->transitions = [];
                $game->notify->messages = [];

                $game->stJobCheckOpposition();

                Assert::true(
                    in_array('shootoutPlays', $game->gamestate->transitions, true),
                    'shootoutPlays'
                );
                $started = $game->notifsOfType('shootoutStarted');
                Assert::count(1, $started, 'shootoutStarted');
                Assert::true((bool) ($started[0]['args']['job'] ?? false), 'notif job');
                Assert::same('Mugging', (string) ($started[0]['args']['jobTitle'] ?? ''), 'notif title');
                $notifJobCard = $started[0]['args']['jobCard'] ?? null;
                Assert::true(is_array($notifJobCard), 'notif jobCard');
                Assert::same($mugging->Id, (int) ($notifJobCard['id'] ?? 0), 'notif jobCard id');
                Assert::same('Mugging', (string) ($notifJobCard['title'] ?? ''), 'notif jobCard title');
                Assert::same('action', (string) ($notifJobCard['type'] ?? ''), 'notif jobCard type');

                $client = $game->getShootoutClientState();
                Assert::true($client['active'], 'client active');
                Assert::true((bool) ($client['job'] ?? false), 'client job');
                Assert::same('Mugging', (string) ($client['jobTitle'] ?? ''), 'client title');
                $clientJobCard = $client['jobCard'] ?? null;
                Assert::true(is_array($clientJobCard), 'client jobCard');
                Assert::same($mugging->Id, (int) ($clientJobCard['id'] ?? 0), 'client jobCard id');
                Assert::same('Mugging', (string) ($clientJobCard['title'] ?? ''), 'client jobCard title');
            },

            'Job shootout at mark home uses named public location' => function () {
                $game = $this->game();
                $markHome = $game->getPlayerHomeName(2);
                $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24085', 2, $markHome);
                $mugging = $this->putMuggingInHand($game, 1);
                $action = $this->actionOf($mugging);

                $desc = $game->describePublicPlayLocation($markHome);
                Assert::same(2, $desc['homePlayerId'], 'home owner');
                Assert::same('Bob', $desc['homePlayerName'], 'home name');
                Assert::false(
                    str_contains($desc['label'], 'opponent'),
                    'not viewer-relative'
                );

                $game->globals->set(Game::JOB_ACTIVE, 1);
                $game->globals->set(Game::JOB_CARD_ID, $mugging->Id);
                $game->globals->set(Game::JOB_ACTION_ID, $action->Id);
                $game->globals->set(Game::JOB_LEADER_ID, $leader->Id);
                $game->globals->set(Game::JOB_LEADER_PLAYER_ID, 1);
                $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
                $game->globals->set(Game::JOB_MARK_PLAYER_ID, 2);
                $game->globals->set(Game::JOB_MARK_LOCATION, $markHome);
                $game->globals->set(Game::JOB_LEADER_POSSE, json_encode([$leader->Id]));
                $game->globals->set(Game::JOB_MARK_POSSE, json_encode([$mark->Id]));
                $game->gamestate->transitions = [];
                $game->notify->messages = [];

                $game->stJobCheckOpposition();

                $started = $game->notifsOfType('shootoutStarted');
                Assert::count(1, $started, 'shootoutStarted');
                $args = $started[0]['args'];
                Assert::same(2, (int) ($args['locationHomePlayerId'] ?? 0), 'notif home id');
                Assert::same('Bob', (string) ($args['locationHomePlayerName'] ?? ''), 'notif home name');
                Assert::true(is_array($args['location'] ?? null), 'nested location arg');
                Assert::same('Bob', (string) ($args['location']['args']['player_name'] ?? ''), 'log name');

                $client = $game->getShootoutClientState();
                Assert::same(2, (int) ($client['locationHomePlayerId'] ?? 0), 'client home id');
                Assert::same('Bob', (string) ($client['locationHomePlayerName'] ?? ''), 'client home name');
                Assert::false(
                    str_contains((string) ($client['locationLabel'] ?? ''), 'opponent'),
                    'client label not opponent'
                );
            },

            'Step 3 joiner adjacent to mark boots AND moves to the mark home' => function () {
                $game = $this->game();
                $markHome = $game->getPlayerHomeName(2);
                $leader = $this->putDude($game, '24078', 1, $game->getPlayerHomeName(1));
                $adjacent = $this->putDude($game, '24085', 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24070', 2, $markHome);
                $game->globals->set(Game::JOB_ACTIVE, 1);
                $game->globals->set(Game::JOB_LEADER_ID, $leader->Id);
                $game->globals->set(Game::JOB_LEADER_PLAYER_ID, 1);
                $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
                $game->globals->set(Game::JOB_MARK_LOCATION, $markHome);
                $game->globals->set(Game::JOB_FORMING_SIDE, 'leader');
                $game->globals->set(Game::JOB_FORM_STEP, 3);
                $game->globals->set(Game::JOB_LEADER_POSSE, json_encode([$leader->Id]));
                $game->notify->messages = [];

                $game->actJoinJobPosse($adjacent->Id);

                $after = $game->getCardObjectFromDb($adjacent->Id);
                Assert::true($after->Booted, 'booted to join');
                Assert::same($markHome, $after->Location, 'moved to mark home');
                $moves = $game->notifsOfType('moveDude');
                Assert::count(1, $moves, 'moveDude notify');
                Assert::same($markHome, (string) ($moves[0]['args']['to_location'] ?? ''), 'to mark');
                Assert::same(
                    Game::LOCATION_TOWN_SQUARE,
                    (string) ($moves[0]['args']['from_location'] ?? ''),
                    'from TS'
                );
                Assert::true(
                    in_array($adjacent->Id, $game->getJobPosseIds(Game::JOB_LEADER_POSSE), true),
                    'in posse'
                );
            },

            'actLeaveJobPosse does not unboot a step 4 joiner who never booted to join' => function () {
                $game = $this->game();
                $markHome = $game->getPlayerHomeName(2);
                $leader = $this->putDude($game, '24078', 1, $markHome);
                $atMark = $this->putDude($game, '24085', 1, $markHome);
                $mark = $this->putDude($game, '24070', 2, $markHome);
                $atMarkCard = $game->getCardObjectFromDb($atMark->Id);
                $atMarkCard->Booted = true; // booted by something unrelated to joining
                $atMarkCard->IsUpdated = true;
                $game->updateCardObjectInDb($atMarkCard);
                $game->globals->set(Game::JOB_ACTIVE, 1);
                $game->globals->set(Game::JOB_LEADER_ID, $leader->Id);
                $game->globals->set(Game::JOB_LEADER_PLAYER_ID, 1);
                $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
                $game->globals->set(Game::JOB_MARK_LOCATION, $markHome);
                $game->globals->set(Game::JOB_FORMING_SIDE, 'leader');
                $game->globals->set(Game::JOB_FORM_STEP, 4);
                $game->globals->set(Game::JOB_LEADER_POSSE, json_encode([$leader->Id]));
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;

                $game->actJoinJobPosse($atMark->Id);
                $game->notify->messages = [];
                $game->actLeaveJobPosse($atMark->Id);

                Assert::true($game->getCardObjectFromDb($atMark->Id)->Booted, 'still booted');
                Assert::count(0, $game->notifsOfType('cardUnbooted'), 'no unboot notify');
            },

            'actLeaveJobPosse removes a joiner, unboots, re-enters form state' => function () {
                $game = $this->game();
                $leaderHome = $game->getPlayerHomeName(1);
                $leader = $this->putDude($game, '24078', 1, $leaderHome);
                $early = $this->putDude($game, '24085', 1, $leaderHome);
                $mark = $this->putDude($game, '24070', 2, $game->getPlayerHomeName(2));
                $game->globals->set(Game::JOB_ACTIVE, 1);
                $game->globals->set(Game::JOB_LEADER_ID, $leader->Id);
                $game->globals->set(Game::JOB_LEADER_PLAYER_ID, 1);
                $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
                $game->globals->set(Game::JOB_MARK_LOCATION, $mark->Location);
                $game->globals->set(Game::JOB_FORMING_SIDE, 'leader');
                $game->globals->set(Game::JOB_FORM_STEP, 1);
                $game->globals->set(Game::JOB_LEADER_POSSE, json_encode([$leader->Id]));
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;

                $game->actJoinJobPosse($early->Id);
                $args = $game->argJobFormLeaderPosse();
                Assert::same([$early->Id], $args['removableDudeIds'], 'leader never removable');
                Assert::true(
                    in_array($leader->Id, $args['leader_posse'], true),
                    'leader in posse arg (white highlight)'
                );

                $game->gamestate->transitions = [];
                $game->notify->messages = [];
                $game->actLeaveJobPosse($early->Id);

                Assert::same(
                    [$leader->Id],
                    $game->getJobPosseIds(Game::JOB_LEADER_POSSE),
                    'only leader left in posse'
                );
                Assert::false($game->getCardObjectFromDb($early->Id)->Booted, 'unbooted on leaving');
                $unboots = $game->notifsOfType('cardUnbooted');
                Assert::count(1, $unboots, 'cardUnbooted notify');
                Assert::same($early->Id, (int) $unboots[0]['args']['card_id'], 'unboot card id');
                $ids = array_map(
                    static fn($c) => $c['dudeId'],
                    $game->getJobLeaderJoinCandidates(1)
                );
                Assert::true(in_array($early->Id, $ids, true), 'can rejoin after unboot');
                Assert::true(
                    in_array('continue', $game->gamestate->transitions, true),
                    'continue transition'
                );
                $updated = $game->notifsOfType('jobPosseUpdated');
                Assert::count(1, $updated, 'jobPosseUpdated notify');
                Assert::same([$leader->Id], $updated[0]['args']['leader_posse'], 'notify posse');
                Assert::same([], $game->argJobFormLeaderPosse()['removableDudeIds'], 'nothing removable');
            },

            'actLeaveJobPosse on the mark side unboots an opposer and re-enters jobFormMarkPosse' => function () {
                $game = $this->game();
                $markHome = $game->getPlayerHomeName(2);
                $leader = $this->putDude($game, '24078', 1, $game->getPlayerHomeName(1));
                $mark = $this->putDude($game, '24070', 2, $markHome);
                $helper = $this->putDude($game, '24085', 2, Game::LOCATION_TOWN_SQUARE);
                $game->globals->set(Game::JOB_ACTIVE, 1);
                $game->globals->set(Game::JOB_LEADER_ID, $leader->Id);
                $game->globals->set(Game::JOB_LEADER_PLAYER_ID, 1);
                $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
                $game->globals->set(Game::JOB_MARK_PLAYER_ID, 2);
                $game->globals->set(Game::JOB_MARK_LOCATION, $markHome);
                $game->globals->set(Game::JOB_FORMING_SIDE, 'mark');
                $game->globals->set(Game::JOB_LEADER_POSSE, json_encode([$leader->Id]));
                $game->globals->set(Game::JOB_MARK_POSSE, '[]');
                $game->activePlayerId = 2;
                $game->currentPlayerId = 2;

                $game->actJoinJobPosse($helper->Id);
                $after = $game->getCardObjectFromDb($helper->Id);
                Assert::true($after->Booted, 'booted to oppose');
                $args = $game->argJobFormMarkPosse();
                Assert::same([$helper->Id], $args['removableDudeIds'], 'opposer removable');
                Assert::true(in_array('continue', $game->gamestate->transitions, true), 'join re-enters');

                $game->gamestate->transitions = [];
                $game->notify->messages = [];
                $game->actLeaveJobPosse($helper->Id);

                Assert::same([], $game->getJobPosseIds(Game::JOB_MARK_POSSE), 'mark posse empty');
                Assert::false($game->getCardObjectFromDb($helper->Id)->Booted, 'unbooted');
                Assert::count(1, $game->notifsOfType('cardUnbooted'), 'cardUnbooted notify');
                $updated = $game->notifsOfType('jobPosseUpdated');
                Assert::same('mark', (string) $updated[0]['args']['side'], 'mark side notify');
                Assert::true(in_array('continue', $game->gamestate->transitions, true), 'continue');
                Assert::true(
                    in_array($helper->Id, $game->argJobFormMarkPosse()['joinableDudeIds'], true),
                    'can oppose again'
                );
            },

            'actLeaveJobPosse rejects the leader and Dudes not in the posse' => function () {
                $game = $this->game();
                $leaderHome = $game->getPlayerHomeName(1);
                $leader = $this->putDude($game, '24078', 1, $leaderHome);
                $outsider = $this->putDude($game, '24085', 1, $leaderHome);
                $mark = $this->putDude($game, '24070', 2, $game->getPlayerHomeName(2));
                $game->globals->set(Game::JOB_ACTIVE, 1);
                $game->globals->set(Game::JOB_LEADER_ID, $leader->Id);
                $game->globals->set(Game::JOB_LEADER_PLAYER_ID, 1);
                $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
                $game->globals->set(Game::JOB_MARK_LOCATION, $mark->Location);
                $game->globals->set(Game::JOB_FORMING_SIDE, 'leader');
                $game->globals->set(Game::JOB_FORM_STEP, 1);
                $game->globals->set(Game::JOB_LEADER_POSSE, json_encode([$leader->Id]));
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;

                foreach ([$leader->Id, $outsider->Id] as $id) {
                    $threw = false;
                    try {
                        $game->actLeaveJobPosse($id);
                    } catch (\Throwable $e) {
                        $threw = true;
                    }
                    Assert::true($threw, 'rejected ' . $id);
                }
                Assert::same([$leader->Id], $game->getJobPosseIds(Game::JOB_LEADER_POSSE), 'posse unchanged');
            },

            'Closing step 2 moves leader and early joiners to the mark home' => function () {
                $game = $this->game();
                $markHome = $game->getPlayerHomeName(2);
                $leaderHome = $game->getPlayerHomeName(1);
                $leader = $this->putDude($game, '24078', 1, $leaderHome);
                $early = $this->putDude($game, '24085', 1, $leaderHome);
                $mark = $this->putDude($game, '24070', 2, $markHome);
                $game->globals->set(Game::JOB_ACTIVE, 1);
                $game->globals->set(Game::JOB_LEADER_ID, $leader->Id);
                $game->globals->set(Game::JOB_LEADER_PLAYER_ID, 1);
                $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
                $game->globals->set(Game::JOB_MARK_LOCATION, $markHome);
                $game->globals->set(Game::JOB_FORMING_SIDE, 'leader');
                $game->globals->set(Game::JOB_FORM_STEP, 1);
                $game->globals->set(Game::JOB_LEADER_POSSE, json_encode([$leader->Id]));
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;

                $game->actJoinJobPosse($early->Id);
                $game->actDoneFormingJobPosse();

                Assert::same(
                    $markHome,
                    $game->getCardObjectFromDb($leader->Id)->Location,
                    'leader at mark home'
                );
                Assert::same(
                    $markHome,
                    $game->getCardObjectFromDb($early->Id)->Location,
                    'early joiner at mark home'
                );
            },
        ];
    }
}
