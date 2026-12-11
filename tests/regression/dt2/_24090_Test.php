<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\Spell;
use Bga\Games\doomtown\cards\dt2\_24090;
use Bga\Games\doomtown\cards\dt2\actions\Action_24090;

/**
 * Jessica Patchett (_24090) — Noon Job, Boot: mark the opposing dude with the most bullets,
 * ace it on success; Outlaws cost reduction by wanted dudes controlled.
 *
 * Fixture bullets: 24078 Allie = 2, 24085 Baker = 2, 24086 Dave = 1, 24079 Ike = 0.
 */
class _24090_Test extends TestCase
{
    public function name(): string
    {
        return '_24090 Jessica Patchett';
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
        $game->players[1]['player_stash'] = 0;
        $game->players[2]['player_stash'] = 0;

        return $game;
    }

    private function putDude(
        FrameworkActionsGame $game,
        string $code,
        int $playerId,
        string $location
    ): Dude {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::instanceOf(Dude::class, $dude, 'dude');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function putJessica(FrameworkActionsGame $game, int $playerId, string $location): _24090
    {
        $card = $this->putDude($game, '24090', $playerId, $location);
        Assert::instanceOf(_24090::class, $card, 'jessica');

        return $card;
    }

    private function actionOf(_24090 $card): Action_24090
    {
        foreach ($card->getActions() as $action) {
            if ($action instanceof Action_24090) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24090 missing');
        throw new \RuntimeException('unreachable');
    }

    private function seedOutfit(FrameworkActionsGame $game, int $playerId, string $code): void
    {
        $outfit = $game->createCardInLocation($code, $game->getPlayerHomeName($playerId), $playerId, $playerId);
        $game->players[$playerId]['outfit_card_id'] = $outfit->Id;
    }

    private function makeWanted(FrameworkActionsGame $game, Dude $dude, int $bounty): void
    {
        $dude->Bounty = $bounty;
        $game->updateCardObjectInDb($dude);
    }

    /**
     * Globals + World seating that stJobResolve expects mid-job (success decided).
     */
    private function seedResolvingJob(
        FrameworkActionsGame $game,
        _24090 $jessica,
        Dude $mark,
        bool $success
    ): Action_24090 {
        $action = $this->actionOf($jessica);
        $game->globals->set(Game::JOB_ACTIVE, 1);
        $game->globals->set(Game::JOB_SUCCESS, $success ? 1 : 0);
        $game->globals->set(Game::JOB_CARD_ID, $jessica->Id);
        $game->globals->set(Game::JOB_ACTION_ID, $action->Id);
        $game->globals->set(Game::JOB_LEADER_ID, $jessica->Id);
        $game->globals->set(Game::JOB_LEADER_PLAYER_ID, 1);
        $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
        $game->globals->set(Game::JOB_MARK_PLAYER_ID, 2);
        $game->globals->set(Game::JOB_MARK_LOCATION, $mark->Location);
        $game->globals->set(Game::JOB_LEADER_POSSE, json_encode([$jessica->Id]));
        $game->globals->set(Game::JOB_MARK_POSSE, '[]');

        return $action;
    }

    public function tests(): array
    {
        return [
            'Printed stats and Noon Job Action are wired' => function () {
                $game = $this->game();
                $jessica = $this->putJessica($game, 1, Game::LOCATION_TOWN_SQUARE);

                Assert::same(10, $jessica->Cost, 'cost');
                Assert::same(5, $jessica->Bullets, 'bullets');
                Assert::same(3, $jessica->Influence, 'influence');
                Assert::same(3, $jessica->Upkeep, 'upkeep');
                Assert::same('Spades13', $jessica->Value, 'poker face');
                $action = $this->actionOf($jessica);
                Assert::true($action->isJob(), 'is a Job');
                Assert::true($action->bootsLeaderToStart(), 'Boot cost');
            },

            // ---- availability -------------------------------------------------------------

            'Unavailable without an opposing dude' => function () {
                $game = $this->game();
                $jessica = $this->putJessica($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);

                Assert::false($this->actionOf($jessica)->isAvailableToPlayer(1, $game), 'no mark');
                Assert::throws(
                    fn() => $game->actHighNoonActinChosen($this->actionOf($jessica)->Id),
                    'That Action is not available',
                    'Actin rejects'
                );
                Assert::same([], $game->gamestate->transitions, 'no transition');
            },

            'Unavailable when Jessica is booted' => function () {
                $game = $this->game();
                $jessica = $this->putJessica($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $jessica->Booted = true;
                $game->updateCardObjectInDb($jessica);

                Assert::false(
                    $this->actionOf($game->getCardObjectFromDb($jessica->Id))->isAvailableToPlayer(1, $game),
                    'booted leader cannot start a job'
                );
            },

            'Unavailable when Jessica is not in play' => function () {
                $game = $this->game();
                $hand = $game->createCardInLocation('24090', $game->getPlayerHandName(1), 1, 1);
                $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);

                Assert::false($this->actionOf($hand)->isAvailableToPlayer(1, $game), 'hand copy');
            },

            // WHY: rules-team ruling — outside a shootout "opposing" is any opponent-controlled
            // dude at any location (opposing-keyword rule).
            'Available when the opposing dude is elsewhere on the board' => function () {
                $game = $this->game();
                $jessica = $this->putJessica($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, '24078', 2, $game->getPlayerHomeName(2));

                Assert::true($this->actionOf($jessica)->isAvailableToPlayer(1, $game), 'broad opposing');
                $ids = array_map(static fn($e) => $e['action']->Id, $game->getAvailableNoonActionsForPlayer(1));
                Assert::true(in_array($this->actionOf($jessica)->Id, $ids, true), 'listed in Actin');
            },

            // ---- mark selection -----------------------------------------------------------

            'Mark candidates are only the opposing dudes tied for most bullets' => function () {
                $game = $this->game();
                $jessica = $this->putJessica($game, 1, Game::LOCATION_TOWN_SQUARE);
                $allie = $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $baker = $this->putDude($game, '24085', 2, $game->getPlayerHomeName(2));
                $this->putDude($game, '24086', 2, Game::LOCATION_TOWN_SQUARE);
                // Own dude with more bullets than anyone opposing must not count.
                $this->putDude($game, '24090', 1, Game::LOCATION_TOWN_SQUARE);

                $ids = array_map(
                    static fn(Dude $d) => $d->Id,
                    $this->actionOf($jessica)->getMarkCandidates($game, 1)
                );
                sort($ids);
                $expected = [$allie->Id, $baker->Id];
                sort($expected);
                Assert::same($expected, $ids, 'tie for 2 bullets');
            },

            'Mark candidates use current bullets, not printed' => function () {
                $game = $this->game();
                $jessica = $this->putJessica($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $dave = $this->putDude($game, '24086', 2, Game::LOCATION_TOWN_SQUARE);
                $dave->ModifiedBullets = 4;
                $game->updateCardObjectInDb($dave);

                $ids = array_map(
                    static fn(Dude $d) => $d->Id,
                    $this->actionOf($jessica)->getMarkCandidates($game, 1)
                );
                Assert::same([$dave->Id], $ids, 'modified bullets win');
            },

            'Single highest-bullets dude is marked automatically after announce and Boot' => function () {
                $game = $this->game();
                $jessica = $this->putJessica($game, 1, Game::LOCATION_TOWN_SQUARE);
                $dave = $this->putDude($game, '24086', 2, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, '24079', 2, $game->getPlayerHomeName(2));
                $action = $this->actionOf($jessica);

                $game->actHighNoonActinChosen($action->Id);

                Assert::same($dave->Id, (int) $game->globals->get(Game::JOB_MARK_ID, 0), 'mark stored');
                Assert::same($jessica->Id, (int) $game->globals->get(Game::JOB_LEADER_ID, 0), 'Jessica leads');
                Assert::same(1, (int) $game->globals->get(Game::JOB_ACTIVE, 0), 'job active');
                Assert::false(
                    in_array('24090', $game->gamestate->transitions, true),
                    'no tie state when only one candidate'
                );
                Assert::true(
                    in_array('formMarkPosse', $game->gamestate->transitions, true),
                    'same-location job goes straight to mark opposition'
                );

                $after = $game->getCardObjectFromDb($jessica->Id);
                Assert::true($after->Booted, 'Boot cost paid');
                Assert::true($after->getActionById($action->Id)->Used, 'ability Used');
                $usedFlags = array_map(
                    static fn(array $n): bool => (bool) ($n['args']['used'] ?? false),
                    $game->notifsOfType('actionUsed')
                );
                Assert::true(in_array(true, $usedFlags, true), 'actionUsed notify');

                Assert::count(1, $game->notifsOfType('jobAnnounced'), 'announced once');
                Assert::same(
                    $jessica->getInjectCode(),
                    $game->notifsOfType('jobAnnounced')[0]['args']['job_inject_code'] ?? '',
                    'announce badge'
                );
                Assert::count(1, $game->notifsOfType('jobLeaderChosen'), 'leader icon');
                $markNotif = $game->notifsOfType('jobMarkChosen');
                Assert::count(1, $markNotif, 'mark icon');
                Assert::same($dave->Id, (int) ($markNotif[0]['args']['mark_dude_id'] ?? 0), 'mark icon id');
                $booted = array_map(
                    static fn(array $n): int => (int) ($n['args']['card_id'] ?? 0),
                    $game->notifsOfType('cardBooted')
                );
                Assert::true(in_array($jessica->Id, $booted, true), 'boot logged');
            },

            'Tie enters the pick state without marking yet; Boot cost already paid' => function () {
                $game = $this->game();
                $jessica = $this->putJessica($game, 1, Game::LOCATION_TOWN_SQUARE);
                $allie = $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $baker = $this->putDude($game, '24085', 2, $game->getPlayerHomeName(2));
                $action = $this->actionOf($jessica);

                $game->actHighNoonActinChosen($action->Id);

                Assert::same(['24090'], $game->gamestate->transitions, 'pick state');
                Assert::same(0, (int) $game->globals->get(Game::JOB_MARK_ID, -1), 'not marked yet');
                Assert::same(0, (int) $game->globals->get(Game::JOB_ACTIVE, -1), 'posse not forming');
                Assert::true($game->getCardObjectFromDb($jessica->Id)->Booted, 'Jessica booted');

                $job = $game->getActiveJobAction();
                Assert::instanceOf(Action_24090::class, $job, 'active job action');
                $args = $job->getArgsFromAction($game, States::HIGH_NOON_24090, 'highNoon24090');
                $ids = array_map('intval', $args['markIds']);
                sort($ids);
                $expected = [$allie->Id, $baker->Id];
                sort($expected);
                Assert::same($expected, $ids, 'markIds are the tied dudes');
            },

            'Tie pick rejects a lower-bullets opposing dude and own dudes' => function () {
                $game = $this->game();
                $jessica = $this->putJessica($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, '24085', 2, Game::LOCATION_TOWN_SQUARE);
                $dave = $this->putDude($game, '24086', 2, Game::LOCATION_TOWN_SQUARE);
                $own = $this->putDude($game, '24079', 1, Game::LOCATION_TOWN_SQUARE);
                $game->actHighNoonActinChosen($this->actionOf($jessica)->Id);
                $job = $game->getActiveJobAction();
                Assert::instanceOf(Action_24090::class, $job, 'job');

                Assert::throws(
                    fn() => $job->resolveSelectMark($game, $dave->Id),
                    'not a legal mark',
                    'not highest'
                );
                Assert::throws(
                    fn() => $job->resolveSelectMark($game, $own->Id),
                    'not a legal mark',
                    'own dude'
                );
                Assert::throws(
                    fn() => $job->resolveSelectMark($game, 987654),
                    'not a legal mark',
                    'bogus id'
                );
                Assert::count(0, $game->notifsOfType('jobMarkChosen'), 'no icon for rejects');
                Assert::same(0, (int) $game->globals->get(Game::JOB_MARK_ID, -1), 'nothing stored');
            },

            'Tie pick marks the chosen dude and starts the posse sequence' => function () {
                $game = $this->game();
                $jessica = $this->putJessica($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $baker = $this->putDude($game, '24085', 2, Game::LOCATION_TOWN_SQUARE);
                $game->actHighNoonActinChosen($this->actionOf($jessica)->Id);
                $game->gamestate->transitions = [];
                $job = $game->getActiveJobAction();
                Assert::instanceOf(Action_24090::class, $job, 'job');

                $job->resolveSelectMark($game, $baker->Id);

                Assert::same($baker->Id, (int) $game->globals->get(Game::JOB_MARK_ID, 0), 'mark');
                Assert::same(1, (int) $game->globals->get(Game::JOB_ACTIVE, 0), 'job active');
                Assert::same($baker->Location, (string) $game->globals->get(Game::JOB_MARK_LOCATION, ''), 'location');
                Assert::count(1, $game->notifsOfType('jobMarkChosen'), 'icon');
                Assert::true(
                    $game->gamestate->transitions !== [],
                    'advanced into the shared job form'
                );
            },

            'Tie pick is rejected when it is not the active player' => function () {
                $game = $this->game();
                $jessica = $this->putJessica($game, 1, Game::LOCATION_TOWN_SQUARE);
                $allie = $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, '24085', 2, Game::LOCATION_TOWN_SQUARE);
                $game->actHighNoonActinChosen($this->actionOf($jessica)->Id);
                $job = $game->getActiveJobAction();
                $game->currentPlayerId = 2;

                Assert::throws(
                    fn() => $job->resolveSelectMark($game, $allie->Id),
                    'not your turn',
                    'wrong player'
                );
            },

            // ---- success: ace the mark ----------------------------------------------------

            'Success aces the mark into its owner Boot Hill and sends Jessica home booted' => function () {
                $game = $this->game();
                $jessica = $this->putJessica($game, 1, Game::LOCATION_TOWN_SQUARE);
                $jessica->Booted = true;
                $game->updateCardObjectInDb($jessica);
                $mark = $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $this->seedResolvingJob($game, $jessica, $mark, true);
                $game->gamestate->transitions = [];

                $game->stJobResolve();

                $markAfter = $game->getCardObjectFromDb($mark->Id);
                Assert::same($game->getPlayerBootHillName(2), $markAfter->Location, 'mark in Boot Hill');
                $jessicaAfter = $game->getCardObjectFromDb($jessica->Id);
                Assert::same($game->getPlayerHomeName(1), $jessicaAfter->Location, 'Jessica home');
                Assert::true($jessicaAfter->Booted, 'Jessica booted');

                $aced = $game->notifsOfType('cardAced');
                Assert::count(1, $aced, 'one cardAced');
                Assert::same($mark->Id, (int) $aced[0]['args']['card_id'], 'aced the mark');
                Assert::same(2, (int) $aced[0]['args']['player_id'], 'Boot Hill owner');
                Assert::contains('${card_inject_code}', $aced[0]['message'], 'inject badge');

                Assert::same(0, (int) $game->globals->get(Game::JOB_CARD_ID, -1), 'job cleared');
                Assert::same(0, (int) $game->globals->get(Game::JOB_ACTIVE, -1), 'job inactive');
                Assert::true(in_array('next', $game->gamestate->transitions, true), 'turn advances');
            },

            'Success logs the job and runs EventJobSucceeded before the posse goes home' => function () {
                $game = $this->game();
                $jessica = $this->putJessica($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $spy = new class extends Dude {
                    /** @var list<object> */
                    public array $seen = [];
                    public string $leaderLocationWhenSeen = '';
                    public ?\Closure $probe = null;

                    public function __construct()
                    {
                        parent::__construct();
                    }

                    public function handleEvent(\Bga\Games\doomtown\world\events\Event $event): void
                    {
                        parent::handleEvent($event);
                        $this->seen[] = $event;
                        if ($event instanceof \Bga\Games\doomtown\world\events\EventJobSucceeded && $this->probe) {
                            $this->leaderLocationWhenSeen = ($this->probe)();
                        }
                    }
                };
                $spy->Id = 999002;
                // WHY: build first — an unbuilt world wipes ad-hoc cards on first queueEvent.
                $game->world->buildWorld();
                $game->world->addCardToWorld($spy);
                $spy->probe = static fn(): string => $game->getCardObjectFromDb($jessica->Id)->Location;
                $action = $this->seedResolvingJob($game, $jessica, $mark, true);

                $game->stJobResolve();

                $logged = $game->notifsOfType('jobSucceeded');
                Assert::count(1, $logged, 'one jobSucceeded notify');
                Assert::contains('succeeds', (string) $logged[0]['message'], 'log says succeeds');
                Assert::contains('${job_inject_code}', (string) $logged[0]['message'], 'job badge');
                Assert::same($jessica->Id, (int) $logged[0]['args']['card_id'], 'job card');
                Assert::same($mark->Id, (int) $logged[0]['args']['mark_dude_id'], 'mark');

                $succeeded = array_values(array_filter(
                    $spy->seen,
                    static fn(object $e): bool => $e instanceof \Bga\Games\doomtown\world\events\EventJobSucceeded
                ));
                Assert::count(1, $succeeded, 'event ran once');
                Assert::same(1, $succeeded[0]->playerId, 'player');
                Assert::same($jessica->Id, $succeeded[0]->leaderId, 'leader');
                Assert::same($mark->Id, $succeeded[0]->markId, 'mark');
                Assert::same($jessica->Id, $succeeded[0]->cardId, 'card');
                Assert::same($action->Id, $succeeded[0]->actionId, 'action');
                Assert::same(
                    Game::LOCATION_TOWN_SQUARE,
                    $spy->leaderLocationWhenSeen,
                    'ran before the posse went home'
                );
            },

            'A failed job does not log success or run EventJobSucceeded' => function () {
                $game = $this->game();
                $jessica = $this->putJessica($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $this->seedResolvingJob($game, $jessica, $mark, false);

                $game->finishJobAfterShootout(false);

                Assert::count(0, $game->notifsOfType('jobSucceeded'), 'no success log');
            },

            // WHY: rulebook Bounty & Wanted — whoever aces a wanted dude claims the bounty.
            'Aced wanted mark pays its bounty to the acting player' => function () {
                $game = $this->game();
                $jessica = $this->putJessica($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $this->makeWanted($game, $mark, 3);
                $game->players[1]['player_stash'] = 1;
                $this->seedResolvingJob($game, $jessica, $mark, true);

                $game->stJobResolve();

                Assert::same(4, (int) $game->players[1]['player_stash'], 'stash +3 bounty');
                $collected = $game->notifsOfType('bountyCollected');
                Assert::count(1, $collected, 'bounty notify');
                Assert::same(1, (int) $collected[0]['args']['player_id'], 'collector');
                Assert::same(3, (int) $collected[0]['args']['bounty'], 'amount');
            },

            'Aced mark discards its goods and spells to their owner discard' => function () {
                $game = $this->game();
                $jessica = $this->putJessica($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $attach = $game->getDudeAttachmentLocationName($mark->Id);
                $goods = $game->createCardInLocation('24153', $attach, 2, 2);
                $spell = $game->createCardInLocation('24181', $attach, 2, 2);
                Assert::instanceOf(Goods::class, $goods, 'goods');
                Assert::instanceOf(Spell::class, $spell, 'spell');
                $game->world->addCardToWorld($goods);
                $game->world->addCardToWorld($spell);
                $this->seedResolvingJob($game, $jessica, $mark, true);

                $game->stJobResolve();

                $discard = $game->getPlayerDiscardName(2);
                Assert::same($discard, $game->getCardObjectFromDb($goods->Id)->Location, 'goods discarded');
                Assert::same($discard, $game->getCardObjectFromDb($spell->Id)->Location, 'spell discarded');
                Assert::same(
                    $game->getPlayerBootHillName(2),
                    $game->getCardObjectFromDb($mark->Id)->Location,
                    'mark aced'
                );
                Assert::count(2, $game->notifsOfType('cardDiscardedFromPlay'), 'attachments synced to clients');
            },

            'Success does nothing to a mark that already left play' => function () {
                $game = $this->game();
                $jessica = $this->putJessica($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $discard = $game->getPlayerDiscardName(2);
                $game->moveCard($mark->Id, $discard, 2, $mark);
                $mark->Location = $discard;
                $game->updateCardObjectInDb($mark);
                $this->seedResolvingJob($game, $jessica, $mark, true);

                $game->stJobResolve();

                Assert::count(0, $game->notifsOfType('cardAced'), 'nothing to ace');
                Assert::same($discard, $game->getCardObjectFromDb($mark->Id)->Location, 'stays in discard');
                Assert::same(0, (int) $game->globals->get(Game::JOB_ACTIVE, -1), 'job still finishes');
            },

            'A failed job leaves the mark in play' => function () {
                $game = $this->game();
                $jessica = $this->putJessica($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $this->seedResolvingJob($game, $jessica, $mark, false);

                $game->finishJobAfterShootout(false);

                Assert::same(Game::LOCATION_TOWN_SQUARE, $game->getCardObjectFromDb($mark->Id)->Location, 'mark stays');
                Assert::count(0, $game->notifsOfType('cardAced'), 'no ace');
                Assert::same(0, (int) $game->globals->get(Game::JOB_ACTIVE, -1), 'job cleared');
            },

            'Used ability stays Used after the job resolves' => function () {
                $game = $this->game();
                $jessica = $this->putJessica($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, '24086', 2, Game::LOCATION_TOWN_SQUARE);
                $action = $this->actionOf($jessica);
                $game->actHighNoonActinChosen($action->Id);
                $game->globals->set(Game::JOB_SUCCESS, 1);
                $game->stJobResolve();

                $after = $game->getCardObjectFromDb($jessica->Id);
                Assert::true($after->getActionById($action->Id)->Used, 'once per turn');
                $params = array_map(
                    static fn($e) => $e['action']->Id,
                    $game->getAvailableNoonActionsForPlayer(1)
                );
                Assert::false(in_array($action->Id, $params, true), 'not offered again this turn');
            },

            // ---- cost reduction -----------------------------------------------------------

            'Outlaws pay 1 less per wanted dude they control' => function () {
                $game = $this->game();
                $this->seedOutfit($game, 1, '24012');
                $jessica = $game->createCardInLocation('24090', $game->getPlayerHandName(1), 1, 1);
                $a = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $b = $this->putDude($game, '24085', 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, '24086', 1, Game::LOCATION_TOWN_SQUARE); // not wanted
                $this->makeWanted($game, $a, 2);
                $this->makeWanted($game, $b, 1);
                // Opponent's wanted dude is not "you control".
                $this->makeWanted($game, $this->putDude($game, '24079', 2, Game::LOCATION_TOWN_SQUARE), 5);

                Assert::same(8, $jessica->getEffectiveCost($game, 1), 'two wanted → 10-2');
                Assert::same(10, (int) $jessica->Cost, 'printed cost untouched');
            },

            'Non-Outlaw outfit pays the printed cost' => function () {
                $game = $this->game();
                $this->seedOutfit($game, 1, '24009'); // Law Dogs
                $jessica = $game->createCardInLocation('24090', $game->getPlayerHandName(1), 1, 1);
                $this->makeWanted($game, $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE), 2);

                Assert::same(10, $jessica->getEffectiveCost($game, 1), 'no discount');
            },

            'Cost reduction never goes below zero' => function () {
                $game = $this->game();
                $this->seedOutfit($game, 1, '24012');
                $jessica = $game->createCardInLocation('24090', $game->getPlayerHandName(1), 1, 1);
                $jessica->Cost = 1;
                $game->updateCardObjectInDb($jessica);
                $this->makeWanted($game, $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE), 1);
                $this->makeWanted($game, $this->putDude($game, '24085', 1, Game::LOCATION_TOWN_SQUARE), 1);

                Assert::same(0, $jessica->getEffectiveCost($game, 1), 'floored at 0');
            },

            'Hand payload carries effectiveCost only while a discount applies' => function () {
                $game = $this->game();
                $this->seedOutfit($game, 1, '24012');
                $jessica = $game->createCardInLocation('24090', $game->getPlayerHandName(1), 1, 1);

                $find = static function (array $hand) use ($jessica): array {
                    foreach ($hand as $card) {
                        if ((int) $card['id'] === $jessica->Id) {
                            return $card;
                        }
                    }
                    return [];
                };

                $none = $find($game->getCardPropertiesInPlayerHand(1));
                Assert::same(10, (int) $none['cost'], 'printed cost still shipped');
                Assert::false(array_key_exists('effectiveCost', $none), 'no discount → no overlay key');

                $a = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $b = $this->putDude($game, '24085', 1, Game::LOCATION_TOWN_SQUARE);
                $this->makeWanted($game, $a, 2);
                $this->makeWanted($game, $b, 1);

                $two = $find($game->getCardPropertiesInPlayerHand(1));
                Assert::same(10, (int) $two['cost'], 'printed cost unchanged');
                Assert::same(8, (int) $two['effectiveCost'], 'two wanted dudes → 8');

                $this->makeWanted($game, $a, 0);
                $one = $find($game->getCardPropertiesInPlayerHand(1));
                Assert::same(9, (int) $one['effectiveCost'], 'one wanted dude → 9');

                $this->makeWanted($game, $b, 0);
                $back = $find($game->getCardPropertiesInPlayerHand(1));
                Assert::false(array_key_exists('effectiveCost', $back), 'discount gone → key dropped');
            },

            'Opponent hand of another Outlaw is priced for its own wanted dudes' => function () {
                $game = $this->game();
                $this->seedOutfit($game, 1, '24012');
                $this->seedOutfit($game, 2, '24012');
                $game->createCardInLocation('24090', $game->getPlayerHandName(2), 2, 2);
                $this->makeWanted($game, $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE), 3);

                $hand = $game->getCardPropertiesInPlayerHand(2);
                Assert::false(array_key_exists('effectiveCost', $hand[0]), 'player 1 wanted dudes do not discount player 2');
            },

            'Recruit affordability and payment use the reduced cost' => function () {
                $game = $this->game();
                $this->seedOutfit($game, 1, '24012');
                $jessica = $game->createCardInLocation('24090', $game->getPlayerHandName(1), 1, 1);
                $this->makeWanted($game, $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE), 2);
                $this->makeWanted($game, $this->putDude($game, '24085', 1, Game::LOCATION_TOWN_SQUARE), 1);
                $card = $game->getCardObjectFromDb($jessica->Id);

                Assert::false($game->canRecruitDude($card, 1, 7), '7 GR is short of 8');
                Assert::true($game->canRecruitDude($card, 1, 8), '8 GR is enough');

                $game->players[1]['player_stash'] = 9;
                $game->actSelectRecruitDude($jessica->Id);

                Assert::same(1, (int) $game->players[1]['player_stash'], 'paid 8, not 10');
                Assert::same(
                    $game->getPlayerHomeName(1),
                    $game->getCardObjectFromDb($jessica->Id)->Location,
                    'recruited home'
                );
                $recruit = $game->notifsOfType('recruitDude');
                Assert::count(1, $recruit, 'recruit notify');
                Assert::same(8, (int) $recruit[0]['args']['cost'], 'log shows paid cost');
            },

            'Recruit is rejected when the reduced cost is still unaffordable' => function () {
                $game = $this->game();
                $this->seedOutfit($game, 1, '24012');
                $jessica = $game->createCardInLocation('24090', $game->getPlayerHandName(1), 1, 1);
                $this->makeWanted($game, $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE), 2);
                $game->players[1]['player_stash'] = 8;

                Assert::throws(
                    fn() => $game->actSelectRecruitDude($jessica->Id),
                    'Ghost Rock',
                    'cost 9 vs stash 8'
                );
            },
        ];
    }
}
