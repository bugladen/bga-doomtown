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
                Assert::true(
                    $this->actionOf($game->getCardObjectFromDb($mugging->Id))->Used,
                    'used'
                );
                Assert::count(1, $game->notifsOfType('actionCardPlayed'), 'announce');
                Assert::true(
                    in_array('24216', $game->gamestate->transitions, true),
                    'to mark GameState'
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
                // finishJobAfterSuccessEffects discards — resolveJobSuccess with no
                // booted attachments calls it.
                Assert::same(
                    $game->getPlayerDiscardName(1),
                    $muggingAfter->Location,
                    'action discarded'
                );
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
        ];
    }
}
