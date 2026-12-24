<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;

/**
 * DT2e 4.9 Call Out a Dude — restrictions, accept/refuse, posse formation.
 */
class CallOutDude_Test extends TestCase
{
    public function name(): string
    {
        return 'Call Out a Dude (High Noon 4.9)';
    }

    private function highNoonGame(): FrameworkActionsGame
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

        return $game;
    }

    private function putDude(
        FrameworkActionsGame $game,
        int $playerId,
        string $location,
        string $code = '24070'
    ): Dude {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'dude seeded');
        $dude->Booted = false;
        $dude->Bounty = 0;
        $game->updateCardObjectInDb($dude);

        return $dude;
    }

    private function putPrivateDeed(FrameworkActionsGame $game, int $playerId): Deed
    {
        // 24125 is Private (The Orphanage).
        $location = $game->getPlayerStreetLeftName($playerId);
        $deed = $game->createCardInLocation('24125', $location, $playerId, $playerId);
        Assert::true($deed instanceof Deed, 'deed seeded');
        $order = (int) $game->cards->countCardsInLocation($location);
        $game->moveCard($deed->Id, $location, max(1, $order), $deed);

        return $deed;
    }

    public function tests(): array
    {
        return [
            'actCallOutDude enters select-leader when a legal mark exists' => function () {
                $game = $this->highNoonGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24071');

                $game->actCallOutDude();

                Assert::same(['callOut'], $game->gamestate->transitions, 'to select leader');
                Assert::true(
                    in_array($leader->Id, array_map(static fn($d) => $d->Id, $game->getCallOutLeadersForPlayer(1)), true),
                    'leader listed'
                );
            },

            'actCallOutDude rejects when no legal mark' => function () {
                $game = $this->highNoonGame();
                $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                Assert::throws(
                    fn() => $game->actCallOutDude(),
                    'call out',
                    'no mark'
                );
            },

            'cannot call out a Dude at their own home' => function () {
                $game = $this->highNoonGame();
                $home2 = $game->getPlayerHomeName(2);
                $leader = $this->putDude($game, 1, $home2);
                $mark = $this->putDude($game, 2, $home2, '24071');

                Assert::false($game->isLegalCallOutMark($leader, $mark), 'home illegal');
                Assert::same([], $game->getCallOutLeadersForPlayer(1), 'no leaders');
            },

            'cannot call out your own Dude' => function () {
                $game = $this->highNoonGame();
                $a = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $b = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24071');
                Assert::false($game->isLegalCallOutMark($a, $b), 'own dude');
            },

            'booted Dude cannot issue a callout' => function () {
                $game = $this->highNoonGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24071');
                $leader->Booted = true;
                $game->updateCardObjectInDb($leader);

                Assert::same([], $game->getCallOutLeadersForPlayer(1), 'booted leader');
                Assert::throws(
                    fn() => $game->actCallOutDude(),
                    'call out',
                    'no unbooted leader'
                );
            },

            'select mark with unbooted mark enters respond for mark controller' => function () {
                $game = $this->highNoonGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24071');
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);

                $game->actSelectCallOutMark($mark->Id);

                Assert::same($mark->Id, (int) $game->globals->get(Game::CALL_OUT_MARK_ID, 0), 'staged');
                Assert::same(['respond'], $game->gamestate->transitions, 'respond');
                Assert::same(2, $game->activePlayerId, 'mark active');
                Assert::count(1, $game->notifsOfType('callOutIssued'), 'issued');
            },

            'select mark with booted mark auto-accepts into shootout' => function () {
                $game = $this->highNoonGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24071');
                $mark->Booted = true;
                $game->updateCardObjectInDb($mark);
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);

                $game->actSelectCallOutMark($mark->Id);

                Assert::same(['accept'], $game->gamestate->transitions, 'auto accept');
            },

            'refuse boots mark and sends them home' => function () {
                $game = $this->highNoonGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24071');
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
                $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);
                $game->activePlayerId = 2;
                $game->currentPlayerId = 2;

                $game->actRefuseCallOut();

                $moved = $game->getCardObjectFromDb($mark->Id);
                Assert::true($moved->Booted, 'booted');
                Assert::same($game->getPlayerHomeName(2), $moved->Location, 'home');
                Assert::same(['next'], $game->gamestate->transitions, 'noon advances');
                Assert::same(0, (int) $game->globals->get(Game::CALL_OUT_LEADER_ID, 0), 'cleared');
            },

            'booted mark cannot refuse' => function () {
                $game = $this->highNoonGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24071');
                $mark->Booted = true;
                $game->updateCardObjectInDb($mark);
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
                $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);
                $game->activePlayerId = 2;
                $game->currentPlayerId = 2;

                Assert::throws(
                    fn() => $game->actRefuseCallOut(),
                    'cannot refuse',
                    'booted refuse'
                );
            },

            'accept starts shootout with both in posses' => function () {
                $game = $this->highNoonGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24071');
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
                $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);
                $game->activePlayerId = 2;
                $game->currentPlayerId = 2;

                $game->actAcceptCallOut();
                Assert::same(['accept'], $game->gamestate->transitions, 'to begin');

                $game->gamestate->transitions = [];
                $game->stShootoutBegin();

                Assert::same(1, (int) $game->globals->get(Game::SHOOTOUT_ACTIVE, 0), 'active');
                Assert::same(
                    Game::LOCATION_TOWN_SQUARE,
                    (string) $game->globals->get(Game::SHOOTOUT_LOCATION, ''),
                    'location'
                );
                Assert::same('leader', (string) $game->globals->get(Game::SHOOTOUT_FORMING_SIDE, ''), 'forming');
                Assert::same(1, $game->activePlayerId, 'leader forms first');
                Assert::count(1, $game->notifsOfType('shootoutStarted'), 'panel notif');
                $started = $game->notifsOfType('shootoutStarted');
                Assert::false((bool) ($started[0]['args']['job'] ?? false), 'not a job shootout');
                Assert::true(($started[0]['args']['jobCard'] ?? null) === null, 'notif no jobCard');
                $client = $game->getShootoutClientState();
                Assert::true($client['active'], 'client active');
                Assert::false((bool) ($client['job'] ?? false), 'client not job');
                Assert::true(($client['jobCard'] ?? null) === null, 'client no jobCard');
                Assert::count(1, $client['leaderPosse'], 'leader posse');
                Assert::count(1, $client['markPosse'], 'mark posse');
            },

            'adjacent unbooted Dude can join posse by booting and moving' => function () {
                $game = $this->highNoonGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $backup = $this->putDude($game, 1, $game->getPlayerHomeName(1), '24071');
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24072');
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
                $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);
                $game->stShootoutBegin();
                $game->gamestate->transitions = [];
                $game->notify->messages = [];
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;

                $game->actJoinPosse($backup->Id);

                $joined = $game->getCardObjectFromDb($backup->Id);
                Assert::true($joined->Booted, 'booted to join');
                Assert::same(Game::LOCATION_TOWN_SQUARE, $joined->Location, 'moved in');
                Assert::same(['join'], $game->gamestate->transitions, 'stay forming');
                Assert::count(1, $game->notifsOfType('posseJoined'), 'joined');
            },

            'actLeavePosse removes added posse member and refunds join boot' => function () {
                $game = $this->highNoonGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $backup = $this->putDude($game, 1, $game->getPlayerHomeName(1), '24071');
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24072');
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
                $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);
                $game->stShootoutBegin();
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;

                // Leader alone is not removable.
                Assert::same([], $game->argShootoutFormPosse()['removableDudeIds'], 'leader not removable');

                $game->actJoinPosse($backup->Id);
                Assert::same([$backup->Id], $game->argShootoutFormPosse()['removableDudeIds'], 'backup removable');

                $game->gamestate->transitions = [];
                $game->notify->messages = [];
                $game->actLeavePosse($backup->Id);

                $left = $game->getCardObjectFromDb($backup->Id);
                Assert::false($left->Booted, 'join boot refunded');
                Assert::same([$leader->Id], $game->getPosseIds(Game::SHOOTOUT_LEADER_POSSE), 'removed from posse');
                Assert::same([], $game->argShootoutFormPosse()['removableDudeIds'], 'no longer removable');
                Assert::same(['join'], $game->gamestate->transitions, 'stay forming');
                Assert::count(1, $game->notifsOfType('cardUnbooted'), 'unbooted notif');
                Assert::count(1, $game->notifsOfType('posseLeft'), 'posseLeft notif');
            },

            'actLeavePosse rejects removing leader or mark' => function () {
                $game = $this->highNoonGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24071');
                $markBackup = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24072');
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
                $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);
                $game->stShootoutBegin();
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;

                Assert::throws(
                    fn() => $game->actLeavePosse($leader->Id),
                    'cannot leave',
                    'leader cannot leave'
                );

                $game->actDoneFormingPosse();
                $game->activePlayerId = 2;
                $game->currentPlayerId = 2;

                Assert::throws(
                    fn() => $game->actLeavePosse($mark->Id),
                    'cannot leave',
                    'mark cannot leave'
                );

                $game->actJoinPosse($markBackup->Id);
                Assert::same([$markBackup->Id], $game->argShootoutFormPosse()['removableDudeIds'], 'mark backup removable');
                $game->actLeavePosse($markBackup->Id);
                Assert::same([$mark->Id], $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), 'mark backup removed');
            },

            'booted adjacent Dude cannot join posse' => function () {
                $game = $this->highNoonGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $backup = $this->putDude($game, 1, $game->getPlayerHomeName(1), '24071');
                $backup->Booted = true;
                $game->updateCardObjectInDb($backup);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24072');
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
                $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);
                $game->stShootoutBegin();
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;

                Assert::throws(
                    fn() => $game->actJoinPosse($backup->Id),
                    'cannot join',
                    'booted adjacent'
                );
            },

            'Private shootout gives bounty to non-owner dudes' => function () {
                $game = $this->highNoonGame();
                $deed = $this->putPrivateDeed($game, 2);
                $seat = $game->getDeedLocationName($deed->Id);
                Assert::true($game->isPrivateLocation($seat), 'private');
                $leader = $this->putDude($game, 1, $seat);
                $mark = $this->putDude($game, 2, $seat, '24071');
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
                $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);

                $game->stShootoutBegin();

                $leaderAfter = $game->getCardObjectFromDb($leader->Id);
                $markAfter = $game->getCardObjectFromDb($mark->Id);
                Assert::same(1, $leaderAfter->Bounty, 'leader bounty');
                Assert::same(0, $markAfter->Bounty, 'owner mark no bounty');
                Assert::count(1, $game->notifsOfType('dudeBountyChanged'), 'bounty notif');
            },

            'done forming both posses enters shootout plays' => function () {
                $game = $this->highNoonGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24071');
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
                $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);
                $game->stShootoutBegin();
                $game->gamestate->transitions = [];
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;

                $game->actDoneFormingPosse();
                Assert::same(['markPosse'], $game->gamestate->transitions, 'mark next');
                Assert::same('mark', (string) $game->globals->get(Game::SHOOTOUT_FORMING_SIDE, ''), 'forming mark');
                Assert::same(2, $game->activePlayerId, 'mark player');

                $game->gamestate->transitions = [];
                $game->currentPlayerId = 2;
                $game->actDoneFormingPosse();
                Assert::same(['plays'], $game->gamestate->transitions, 'plays');
                Assert::same('', (string) $game->globals->get(Game::SHOOTOUT_FORMING_SIDE, ''), 'forming done');
            },

            'argHighNoon exposes canCallOutDude' => function () {
                $game = $this->highNoonGame();
                $args = $game->argHighNoon();
                Assert::false($args['canCallOutDude'] === true, 'none yet');

                $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24071');
                $args = $game->argHighNoon();
                Assert::true($args['canCallOutDude'] === true, 'ready');
                Assert::true($args['callOutLeaderIds'] !== [], 'ids');
            },

            'shootout end resumes High Noon after caller' => function () {
                $game = $this->highNoonGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24071');
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
                $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);
                $game->stShootoutBegin();
                $game->gamestate->transitions = [];
                $game->notify->messages = [];

                $game->stShootoutEnd();

                Assert::same(0, (int) $game->globals->get(Game::SHOOTOUT_ACTIVE, 0), 'cleared');
                Assert::count(1, $game->notifsOfType('shootoutEnded'), 'ended');
                Assert::same(['next'], $game->gamestate->transitions, 'noon next');
                Assert::same(2, $game->activePlayerId, 'advanced past caller');
            },
        ];
    }
}
