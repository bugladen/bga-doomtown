<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24103;

/**
 * Jacqueline Isham (_24103) — mark/oppose join → Stud until shootout end.
 */
class _24103_Test extends TestCase
{
    public function name(): string
    {
        return '_24103 Jacqueline Isham';
    }

    private function shootoutGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->globals->set(Game::PASS_COUNT, 0);
        $game->globals->set(Game::CALL_OUT_LEADER_ID, 0);
        $game->globals->set(Game::CALL_OUT_MARK_ID, 0);
        $game->clearShootoutState();
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];

        return $game;
    }

    private function putDude(
        FrameworkActionsGame $game,
        int $playerId,
        string $location,
        string $code
    ): Dude {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'dude seeded');
        $dude->Booted = false;
        $dude->Bounty = 0;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    public function tests(): array
    {
        return [
            'Mark-side join becomes Stud until shootout end' => function () {
                $game = $this->shootoutGame();
                $jac = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24103');
                Assert::instanceOf(_24103::class, $jac, 'jac');
                Assert::same('Draw', $game->getEffectiveBulletType($jac), 'printed draw');
                $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$jac->Id]));
                $game->notify->messages = [];

                $game->world->queueEvent(
                    EventFactory::createDudeJoinedPosseEvent($jac->Id, 1, 'mark', 'shootout')
                );
                $game->world->runEvents(true);

                Assert::true($game->isDudeStudUntilShootoutEnd($jac->Id), 'flagged');
                Assert::same('Stud', $game->getEffectiveBulletType($jac), 'effective stud');
                Assert::count(1, $game->notifsOfType('message'), 'announce');
                Assert::count(1, $game->notifsOfType('shootoutPanelBulletTypes'), 'panel');
                $panel = $game->notifsOfType('shootoutPanelBulletTypes')[0]['args']['bullet_types'] ?? [];
                Assert::same('Stud', $panel[(string) $jac->Id] ?? null, 'panel stud');
            },

            'Leader-side join does not become Stud' => function () {
                $game = $this->shootoutGame();
                $jac = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24103');
                $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);

                $game->world->queueEvent(
                    EventFactory::createDudeJoinedPosseEvent($jac->Id, 1, 'leader', 'shootout')
                );
                $game->world->runEvents(true);

                Assert::false($game->isDudeStudUntilShootoutEnd($jac->Id), 'no flag');
                Assert::same('Draw', $game->getEffectiveBulletType($jac), 'stays draw');
            },

            'Job opposing join (mark + job context) becomes Stud' => function () {
                $game = $this->shootoutGame();
                $jac = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24103');
                // Job form: shootout not active yet — flag still set; panel notify deferred.
                $game->globals->set(Game::SHOOTOUT_ACTIVE, 0);

                $game->world->queueEvent(
                    EventFactory::createDudeJoinedPosseEvent($jac->Id, 2, 'mark', 'job')
                );
                $game->world->runEvents(true);

                Assert::true($game->isDudeStudUntilShootoutEnd($jac->Id), 'flagged pre-shootout');
                Assert::same('Stud', $game->getEffectiveBulletType($jac), 'stud before shootout');
                Assert::count(0, $game->notifsOfType('shootoutPanelBulletTypes'), 'panel deferred');
            },

            'Job-form join stamps hover Condition (no panel yet)' => function () {
                $game = $this->shootoutGame();
                $jac = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24103');
                $game->globals->set(Game::SHOOTOUT_ACTIVE, 0);
                $game->notify->messages = [];

                $game->world->queueEvent(
                    EventFactory::createDudeJoinedPosseEvent($jac->Id, 2, 'mark', 'job')
                );
                $game->world->runEvents(true);

                $fresh = $game->getCardObjectFromDb($jac->Id);
                Assert::true($fresh->hasCondition(Game::STUD_UNTIL_END_CONDITION), 'condition stored');
                $started = $game->notifsOfType('condition24103Started');
                Assert::count(1, $started, 'condition24103Started');
                Assert::same($jac->Id, (int) ($started[0]['args']['cardId'] ?? 0), 'cardId');
                Assert::true(
                    in_array(
                        Game::STUD_UNTIL_END_CONDITION,
                        $started[0]['args']['dude']['conditions'] ?? [],
                        true
                    ),
                    'props carry condition'
                );
            },

            'Leader join and wrong dude never get the Condition' => function () {
                $game = $this->shootoutGame();
                $jac = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24103');
                $other = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24070');

                $game->world->queueEvent(
                    EventFactory::createDudeJoinedPosseEvent($jac->Id, 1, 'leader', 'job')
                );
                $game->world->queueEvent(
                    EventFactory::createDudeJoinedPosseEvent($other->Id, 1, 'mark', 'job')
                );
                $game->world->runEvents(true);

                Assert::false(
                    $game->getCardObjectFromDb($jac->Id)->hasCondition(Game::STUD_UNTIL_END_CONDITION),
                    'leader no condition'
                );
                Assert::count(0, $game->notifsOfType('condition24103Started'), 'no notif');
            },

            'Shootout end clears the Condition' => function () {
                $game = $this->shootoutGame();
                $jac = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24103');
                $game->world->queueEvent(
                    EventFactory::createDudeJoinedPosseEvent($jac->Id, 2, 'mark', 'job')
                );
                $game->world->runEvents(true);
                $game->notify->messages = [];

                $game->clearShootoutState();

                Assert::false(
                    $game->getCardObjectFromDb($jac->Id)->hasCondition(Game::STUD_UNTIL_END_CONDITION),
                    'condition gone'
                );
                Assert::count(1, $game->notifsOfType('condition24103Ended'), 'ended notif');
                Assert::false($game->isDudeStudUntilShootoutEnd($jac->Id), 'flag gone');
            },

            'Job ending with no shootout clears Stud flag and Condition' => function () {
                $game = $this->shootoutGame();
                $jac = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24103');
                $game->world->queueEvent(
                    EventFactory::createDudeJoinedPosseEvent($jac->Id, 2, 'mark', 'job')
                );
                $game->world->runEvents(true);
                $game->globals->set(Game::SHOOTOUT_ACTIVE, 0);
                $game->notify->messages = [];

                $game->clearJobState();

                Assert::false($game->isDudeStudUntilShootoutEnd($jac->Id), 'flag gone');
                Assert::false(
                    $game->getCardObjectFromDb($jac->Id)->hasCondition(Game::STUD_UNTIL_END_CONDITION),
                    'condition gone'
                );
                Assert::count(1, $game->notifsOfType('condition24103Ended'), 'ended notif');
            },

            'clearJobState keeps Stud while the job shootout is active' => function () {
                $game = $this->shootoutGame();
                $jac = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24103');
                $game->world->queueEvent(
                    EventFactory::createDudeJoinedPosseEvent($jac->Id, 2, 'mark', 'job')
                );
                $game->world->runEvents(true);
                $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);

                $game->clearJobState();

                Assert::true($game->isDudeStudUntilShootoutEnd($jac->Id), 'flag kept');
                Assert::true(
                    $game->getCardObjectFromDb($jac->Id)->hasCondition(Game::STUD_UNTIL_END_CONDITION),
                    'condition kept'
                );
            },

            'Real job flow: joining the opposing posse studs, leaving unstuds' => function () {
                $game = $this->shootoutGame();
                $markHome = $game->getPlayerHomeName(2);
                $leader = $this->putDude($game, 1, $game->getPlayerHomeName(1), '24078');
                $mark = $this->putDude($game, 2, $markHome, '24070');
                $jac = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24103');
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
                $game->notify->messages = [];

                $game->actJoinJobPosse($jac->Id);

                Assert::true($game->isDudeStudUntilShootoutEnd($jac->Id), 'stud after joining');
                Assert::true(
                    $game->getCardObjectFromDb($jac->Id)->hasCondition(Game::STUD_UNTIL_END_CONDITION),
                    'condition after joining'
                );

                $game->notify->messages = [];
                $game->actLeaveJobPosse($jac->Id);

                Assert::false($game->isDudeStudUntilShootoutEnd($jac->Id), 'flag cleared on leave');
                Assert::false(
                    $game->getCardObjectFromDb($jac->Id)->hasCondition(Game::STUD_UNTIL_END_CONDITION),
                    'condition cleared on leave'
                );
                Assert::count(1, $game->notifsOfType('condition24103Ended'), 'ended notif');
                Assert::same('Draw', $game->getEffectiveBulletType($game->getCardObjectFromDb($jac->Id)), 'draw again');

                // Rejoining re-applies it.
                $game->actJoinJobPosse($jac->Id);
                Assert::true($game->isDudeStudUntilShootoutEnd($jac->Id), 'stud again after rejoin');
            },

            'Real job flow: joining the job leader posse never studs' => function () {
                $game = $this->shootoutGame();
                $leaderHome = $game->getPlayerHomeName(1);
                $leader = $this->putDude($game, 1, $leaderHome, '24078');
                $jac = $this->putDude($game, 1, $leaderHome, '24103');
                $mark = $this->putDude($game, 2, $game->getPlayerHomeName(2), '24070');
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
                $game->notify->messages = [];

                $game->actJoinJobPosse($jac->Id);

                Assert::true(
                    in_array($jac->Id, $game->getJobPosseIds(Game::JOB_LEADER_POSSE), true),
                    'joined leader posse'
                );
                Assert::false($game->isDudeStudUntilShootoutEnd($jac->Id), 'no stud');
                Assert::count(0, $game->notifsOfType('condition24103Started'), 'no condition');
                Assert::same('Draw', $game->getEffectiveBulletType($game->getCardObjectFromDb($jac->Id)), 'draw');

                // Leaving the leader posse must not touch an (absent) stud state.
                $game->actLeaveJobPosse($jac->Id);
                Assert::count(0, $game->notifsOfType('condition24103Ended'), 'no ended notif');
            },

            'unmarkDudeStudUntilShootoutEnd ignores ids that are not flagged' => function () {
                $game = $this->shootoutGame();
                $jac = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24103');
                $game->markDudeStudUntilShootoutEnd($jac->Id);

                $game->unmarkDudeStudUntilShootoutEnd(999999);

                Assert::true($game->isDudeStudUntilShootoutEnd($jac->Id), 'other ids ignored');
            },

            'Wrong dude joining does not stud Jacqueline' => function () {
                $game = $this->shootoutGame();
                $jac = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24103');
                $other = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24070');
                $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);

                $game->world->queueEvent(
                    EventFactory::createDudeJoinedPosseEvent($other->Id, 1, 'mark', 'shootout')
                );
                $game->world->runEvents(true);

                Assert::false($game->isDudeStudUntilShootoutEnd($jac->Id), 'jac untouched');
                Assert::same('Draw', $game->getEffectiveBulletType($jac), 'still draw');
                unset($other);
            },

            'Auto-join as mark studs on stShootoutBegin' => function () {
                $game = $this->shootoutGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24070');
                $jac = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24103');
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
                $game->globals->set(Game::CALL_OUT_MARK_ID, $jac->Id);
                $game->notify->messages = [];

                $game->stShootoutBegin();

                Assert::true($game->isDudeStudUntilShootoutEnd($jac->Id), 'mark auto-join');
                Assert::same('Stud', $game->getEffectiveBulletType($jac), 'stud');

                // Regression: auto-join notifies before shootoutStarted; client rebuilds
                // shootout state from that notif, so it must carry the Stud override.
                $started = $game->notifsOfType('shootoutStarted');
                Assert::count(1, $started, 'shootoutStarted');
                Assert::same(
                    'Stud',
                    $started[0]['args']['bullet_types'][(string) $jac->Id] ?? null,
                    'shootoutStarted carries Stud override'
                );
            },

            'Opposed job shootoutStarted carries Stud override for Jacqueline' => function () {
                $game = $this->shootoutGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24078');
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24085');
                $jac = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24103');

                $game->globals->set(Game::JOB_ACTIVE, 1);
                $game->globals->set(Game::JOB_LEADER_ID, $leader->Id);
                $game->globals->set(Game::JOB_LEADER_PLAYER_ID, 1);
                $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
                $game->globals->set(Game::JOB_MARK_PLAYER_ID, 2);
                $game->globals->set(Game::JOB_MARK_LOCATION, $mark->Location);
                $game->globals->set(Game::JOB_LEADER_POSSE, json_encode([$leader->Id]));
                $game->globals->set(Game::JOB_MARK_POSSE, json_encode([$mark->Id, $jac->Id]));

                // Job form: she joins the opposing posse before any shootout is active.
                $game->world->queueEvent(
                    EventFactory::createDudeJoinedPosseEvent($jac->Id, 2, 'mark', 'job')
                );
                $game->world->runEvents(true);
                Assert::true($game->isDudeStudUntilShootoutEnd($jac->Id), 'flagged during job form');

                $game->gamestate->transitions = [];
                $game->notify->messages = [];
                $game->stJobCheckOpposition();

                $started = $game->notifsOfType('shootoutStarted');
                Assert::count(1, $started, 'shootoutStarted');
                Assert::same(
                    'Stud',
                    $started[0]['args']['bullet_types'][(string) $jac->Id] ?? null,
                    'job shootoutStarted carries Stud override'
                );
                Assert::same('Stud', $game->getShootoutClientState()['panelBulletTypes'][(string) $jac->Id] ?? null, 'client state');
            },

            'Auto-join as leader does not stud' => function () {
                $game = $this->shootoutGame();
                $jac = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24103');
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24071');
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $jac->Id);
                $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);

                $game->stShootoutBegin();

                Assert::false($game->isDudeStudUntilShootoutEnd($jac->Id), 'leader no stud');
                Assert::same('Draw', $game->getEffectiveBulletType($jac), 'draw');
            },

            'actJoinPosse as mark backup studs Jacqueline' => function () {
                $game = $this->shootoutGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24070');
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24071');
                $jac = $this->putDude($game, 2, $game->getPlayerHomeName(2), '24103');
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
                $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);
                $game->stShootoutBegin();
                $game->gamestate->transitions = [];
                $game->notify->messages = [];
                $game->activePlayerId = 2;
                $game->currentPlayerId = 2;
                $game->globals->set(Game::SHOOTOUT_FORMING_SIDE, 'mark');

                $game->actJoinPosse($jac->Id);

                Assert::true($game->isDudeStudUntilShootoutEnd($jac->Id), 'joined mark');
                Assert::same('Stud', $game->getEffectiveBulletType($jac), 'stud');
                Assert::count(1, $game->notifsOfType('posseJoined'), 'joined');
            },

            'Stud survives round clear; clears on shootout end' => function () {
                $game = $this->shootoutGame();
                $jac = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24103');
                $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$jac->Id]));
                $game->markDudeStudUntilShootoutEnd($jac->Id);
                Assert::same('Stud', $game->getEffectiveBulletType($jac), 'stud');

                // Chamber next round clears Dave all-Draw, not Jacqueline Stud.
                $game->globals->set(Game::SHOOTOUT_ALL_DRAW_ROUND, 1);
                Assert::same('Draw', $game->getEffectiveBulletType($jac), 'dave overrides');
                $game->globals->set(Game::SHOOTOUT_ALL_DRAW_ROUND, 0);
                Assert::same('Stud', $game->getEffectiveBulletType($jac), 'stud after round');
                Assert::true($game->isDudeStudUntilShootoutEnd($jac->Id), 'flag remains');

                $game->clearShootoutState();
                Assert::false($game->isDudeStudUntilShootoutEnd($jac->Id), 'cleared');
                Assert::same('Draw', $game->getEffectiveBulletType($jac), 'printed again');
            },

            'Client shootout state includes Stud panel override' => function () {
                $game = $this->shootoutGame();
                $jac = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24103');
                $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$jac->Id]));
                $game->markDudeStudUntilShootoutEnd($jac->Id);

                $client = $game->getShootoutClientState();
                Assert::same('Stud', $client['panelBulletTypes'][(string) $jac->Id] ?? null, 'client map');
            },
        ];
    }
}
