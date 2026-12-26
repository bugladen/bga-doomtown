<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24073;
use Bga\Games\doomtown\cards\dt2\_24261;
use Bga\Games\doomtown\cards\dt2\actions\Action_24073;

/**
 * Judge Harry Somerset (_24073) — Noon Job, Boot: mark a wanted dude; a 2-stud
 * Gunslinger token enters play booted and joins the posse; success discards the mark.
 *
 * Fixtures: 24078 Allie, 24086 Dave, 24079 Ike.
 */
class _24073_Test extends TestCase
{
    public function name(): string
    {
        return '_24073 Judge Harry Somerset';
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
        $game->globals->set(Game::SHOOTOUT_ACTIVE, 0);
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

    private function putHarry(FrameworkActionsGame $game, int $playerId, string $location): _24073
    {
        $card = $this->putDude($game, '24073', $playerId, $location);
        Assert::instanceOf(_24073::class, $card, 'harry');

        return $card;
    }

    private function actionOf(_24073 $card): Action_24073
    {
        foreach ($card->getActions() as $action) {
            if ($action instanceof Action_24073) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24073 missing');
        throw new \RuntimeException('unreachable');
    }

    private function makeWanted(FrameworkActionsGame $game, Dude $dude, int $bounty): void
    {
        $game->setBountyOnDude($dude, $bounty, 0);
    }

    /**
     * @return list<int>
     */
    private function tokenIdsInLeaderPosse(FrameworkActionsGame $game): array
    {
        $ids = [];
        foreach ($game->getJobPosseIds(Game::JOB_LEADER_POSSE) as $id) {
            $card = $game->getCardObjectFromDb($id);
            if ($card instanceof _24261) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    private function seedResolvingJob(
        FrameworkActionsGame $game,
        _24073 $harry,
        Dude $mark,
        bool $success
    ): Action_24073 {
        $action = $this->actionOf($harry);
        $game->globals->set(Game::JOB_ACTIVE, 1);
        $game->globals->set(Game::JOB_SUCCESS, $success ? 1 : 0);
        $game->globals->set(Game::JOB_CARD_ID, $harry->Id);
        $game->globals->set(Game::JOB_ACTION_ID, $action->Id);
        $game->globals->set(Game::JOB_LEADER_ID, $harry->Id);
        $game->globals->set(Game::JOB_LEADER_PLAYER_ID, 1);
        $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
        $game->globals->set(Game::JOB_MARK_PLAYER_ID, (int) $mark->ControllerId);
        $game->globals->set(Game::JOB_MARK_LOCATION, $mark->Location);
        $game->globals->set(Game::JOB_LEADER_POSSE, json_encode([$harry->Id]));
        $game->globals->set(Game::JOB_MARK_POSSE, '[]');

        return $action;
    }

    public function tests(): array
    {
        return [
            'Printed stats, starting-gang ban, and Noon Job Action are wired' => function () {
                $game = $this->game();
                $harry = $this->putHarry($game, 1, Game::LOCATION_TOWN_SQUARE);

                Assert::same(7, $harry->Cost, 'cost');
                Assert::same(1, $harry->Bullets, 'bullets');
                Assert::same(3, $harry->Influence, 'influence');
                Assert::same(2, $harry->Upkeep, 'upkeep');
                Assert::same('Spades8', $harry->Value, 'poker face');
                Assert::same('Draw', $harry->Shooter, 'draw');
                Assert::true($harry->hasKeyword('Deputy'), 'deputy');
                Assert::true($harry->hasKeyword('Experienced'), 'experienced');
                Assert::false($harry->canBeInStartingGang(), 'banned from starting gang');
                $action = $this->actionOf($harry);
                Assert::true($action->isJob(), 'is a Job');
                Assert::true($action->bootsLeaderToStart(), 'Boot cost');
            },

            'Unavailable without a wanted dude' => function () {
                $game = $this->game();
                $harry = $this->putHarry($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);

                Assert::false($this->actionOf($harry)->isAvailableToPlayer(1, $game), 'no wanted mark');
            },

            'Unavailable when Harry is booted' => function () {
                $game = $this->game();
                $harry = $this->putHarry($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $this->makeWanted($game, $mark, 1);
                $harry->Booted = true;
                $game->updateCardObjectInDb($harry);

                Assert::false(
                    $this->actionOf($game->getCardObjectFromDb($harry->Id))->isAvailableToPlayer(1, $game),
                    'booted leader'
                );
            },

            'Unavailable when Harry is not in play' => function () {
                $game = $this->game();
                $hand = $game->createCardInLocation('24073', $game->getPlayerHandName(1), 1, 1);
                $mark = $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $this->makeWanted($game, $mark, 1);

                Assert::false($this->actionOf($hand)->isAvailableToPlayer(1, $game), 'hand copy');
            },

            'Wanted dude elsewhere on the board is a legal mark' => function () {
                $game = $this->game();
                $harry = $this->putHarry($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24078', 2, $game->getPlayerHomeName(2));
                $this->makeWanted($game, $mark, 2);

                Assert::true($this->actionOf($harry)->isAvailableToPlayer(1, $game), 'broad wanted');
                $ids = array_map(static fn($e) => $e['action']->Id, $game->getAvailableNoonActionsForPlayer(1));
                Assert::true(in_array($this->actionOf($harry)->Id, $ids, true), 'listed in Actin');
            },

            'Own wanted dude is a legal mark; unwanted and Harry himself are not' => function () {
                $game = $this->game();
                $harry = $this->putHarry($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->makeWanted($game, $harry, 1);
                $own = $this->putDude($game, '24079', 1, Game::LOCATION_TOWN_SQUARE);
                $this->makeWanted($game, $own, 1);
                $unwanted = $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);

                $ids = array_map(
                    static fn(Dude $d) => $d->Id,
                    $this->actionOf($harry)->getMarkCandidates($game, 1)
                );
                Assert::same([$own->Id], $ids, 'only the other wanted dude');
                Assert::false(in_array($harry->Id, $ids, true), 'leader excluded');
                Assert::false(in_array($unwanted->Id, $ids, true), 'unwanted excluded');
            },

            'Single wanted dude is marked automatically; token joins booted' => function () {
                $game = $this->game();
                $harry = $this->putHarry($game, 1, Game::LOCATION_TOWN_SQUARE);
                $dave = $this->putDude($game, '24086', 2, Game::LOCATION_TOWN_SQUARE);
                $this->makeWanted($game, $dave, 1);
                $action = $this->actionOf($harry);

                $game->actHighNoonActinChosen($action->Id);

                Assert::same($dave->Id, (int) $game->globals->get(Game::JOB_MARK_ID, 0), 'mark stored');
                Assert::same($harry->Id, (int) $game->globals->get(Game::JOB_LEADER_ID, 0), 'Harry leads');
                Assert::same(1, (int) $game->globals->get(Game::JOB_ACTIVE, 0), 'job active');
                Assert::false(
                    in_array('24073', $game->gamestate->transitions, true),
                    'no pick state when only one candidate'
                );

                $after = $game->getCardObjectFromDb($harry->Id);
                Assert::true($after->Booted, 'Boot cost paid');
                Assert::true($after->getActionById($action->Id)->Used, 'ability Used');

                $tokenIds = $this->tokenIdsInLeaderPosse($game);
                Assert::count(1, $tokenIds, 'one Gunslinger in the posse');
                $token = $game->getCardObjectFromDb($tokenIds[0]);
                Assert::instanceOf(_24261::class, $token, 'gunslinger');
                Assert::true($token->Booted, 'token enters booted');
                Assert::same(Game::LOCATION_TOWN_SQUARE, $token->Location, 'token at leader location');
                Assert::count(1, $game->notifsOfType('tokenEnteredPlay'), 'token entered');
                $started = $game->notifsOfType('jobStarted');
                Assert::count(1, $started, 'job started');
                Assert::true(
                    in_array($token->Id, $started[0]['args']['leader_posse'] ?? [], true),
                    'jobStarted posse includes the token'
                );
            },

            'Token rides the posse move to a distant mark' => function () {
                $game = $this->game();
                $harry = $this->putHarry($game, 1, $game->getPlayerHomeName(1));
                $mark = $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $this->makeWanted($game, $mark, 1);

                $game->actHighNoonActinChosen($this->actionOf($harry)->Id);

                $tokenIds = $this->tokenIdsInLeaderPosse($game);
                Assert::count(1, $tokenIds, 'token joined');
                Assert::same(
                    Game::LOCATION_TOWN_SQUARE,
                    $game->getCardObjectFromDb($tokenIds[0])->Location,
                    'token moved with the posse'
                );
                Assert::same(
                    Game::LOCATION_TOWN_SQUARE,
                    $game->getCardObjectFromDb($harry->Id)->Location,
                    'Harry moved to the mark'
                );
            },

            'Several wanted dudes enter the pick state; Boot already paid' => function () {
                $game = $this->game();
                $harry = $this->putHarry($game, 1, Game::LOCATION_TOWN_SQUARE);
                $allie = $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $dave = $this->putDude($game, '24086', 2, $game->getPlayerHomeName(2));
                $this->makeWanted($game, $allie, 1);
                $this->makeWanted($game, $dave, 2);

                $game->actHighNoonActinChosen($this->actionOf($harry)->Id);

                Assert::same(['24073'], $game->gamestate->transitions, 'pick state');
                Assert::same(0, (int) $game->globals->get(Game::JOB_MARK_ID, -1), 'not marked yet');
                Assert::true($game->getCardObjectFromDb($harry->Id)->Booted, 'Harry booted');

                $job = $game->getActiveJobAction();
                Assert::instanceOf(Action_24073::class, $job, 'active job action');
                $args = $job->getArgsFromAction($game, States::HIGH_NOON_24073, 'highNoon24073');
                $ids = array_map('intval', $args['markIds']);
                sort($ids);
                $expected = [$allie->Id, $dave->Id];
                sort($expected);
                Assert::same($expected, $ids, 'markIds are the wanted dudes');
            },

            'Pick rejects an unwanted dude, Harry himself, and a bogus id' => function () {
                $game = $this->game();
                $harry = $this->putHarry($game, 1, Game::LOCATION_TOWN_SQUARE);
                $allie = $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $dave = $this->putDude($game, '24086', 2, Game::LOCATION_TOWN_SQUARE);
                $unwanted = $this->putDude($game, '24079', 2, Game::LOCATION_TOWN_SQUARE);
                $this->makeWanted($game, $allie, 1);
                $this->makeWanted($game, $dave, 1);
                $game->actHighNoonActinChosen($this->actionOf($harry)->Id);
                $job = $game->getActiveJobAction();
                Assert::instanceOf(Action_24073::class, $job, 'job');

                Assert::throws(
                    fn() => $job->resolveSelectMark($game, $unwanted->Id),
                    'not a legal mark',
                    'unwanted'
                );
                Assert::throws(
                    fn() => $job->resolveSelectMark($game, $harry->Id),
                    'not a legal mark',
                    'leader'
                );
                Assert::throws(
                    fn() => $job->resolveSelectMark($game, 987654),
                    'not a legal mark',
                    'bogus id'
                );
                Assert::same(0, (int) $game->globals->get(Game::JOB_MARK_ID, -1), 'nothing stored');
            },

            'Pick marks the chosen dude, spawns the token, and starts the posse sequence' => function () {
                $game = $this->game();
                $harry = $this->putHarry($game, 1, Game::LOCATION_TOWN_SQUARE);
                $allie = $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $dave = $this->putDude($game, '24086', 2, Game::LOCATION_TOWN_SQUARE);
                $this->makeWanted($game, $allie, 1);
                $this->makeWanted($game, $dave, 1);
                $game->actHighNoonActinChosen($this->actionOf($harry)->Id);
                $game->gamestate->transitions = [];
                $job = $game->getActiveJobAction();
                Assert::instanceOf(Action_24073::class, $job, 'job');

                $job->resolveSelectMark($game, $dave->Id);

                Assert::same($dave->Id, (int) $game->globals->get(Game::JOB_MARK_ID, 0), 'mark');
                Assert::same(1, (int) $game->globals->get(Game::JOB_ACTIVE, 0), 'job active');
                Assert::count(1, $this->tokenIdsInLeaderPosse($game), 'token joined');
                Assert::true($game->gamestate->transitions !== [], 'advanced into the shared job form');
            },

            'Own wanted mark cannot join the leader posse; leader posse cannot oppose' => function () {
                $game = $this->game();
                $harry = $this->putHarry($game, 1, Game::LOCATION_TOWN_SQUARE);
                $own = $this->putDude($game, '24079', 1, Game::LOCATION_TOWN_SQUARE);
                $helper = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $this->makeWanted($game, $own, 1);

                $game->actHighNoonActinChosen($this->actionOf($harry)->Id);

                $leaderJoinIds = array_map(
                    static fn(array $c) => $c['dudeId'],
                    $game->getJobLeaderJoinCandidates(1)
                );
                Assert::false(in_array($own->Id, $leaderJoinIds, true), 'mark cannot join leader posse');
                Assert::true(in_array($helper->Id, $leaderJoinIds, true), 'other own dude can join');

                $game->globals->set(Game::JOB_FORMING_SIDE, 'mark');
                $game->activePlayerId = 1;
                $markArgs = $game->argJobFormMarkPosse();
                $joinable = array_map('intval', $markArgs['joinableDudeIds']);
                Assert::false(in_array($harry->Id, $joinable, true), 'Harry stays in leader posse');
                Assert::true(in_array($own->Id, $joinable, true), 'mark may join opposing posse');
                $tokenIds = $this->tokenIdsInLeaderPosse($game);
                Assert::false(in_array($tokenIds[0], $joinable, true), 'token stays in leader posse');
            },

            'Success discards the mark and removes the Gunslinger without a shootout' => function () {
                $game = $this->game();
                $harry = $this->putHarry($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $this->makeWanted($game, $mark, 3);
                $game->players[1]['player_stash'] = 1;

                $game->actHighNoonActinChosen($this->actionOf($harry)->Id);
                $tokenIds = $this->tokenIdsInLeaderPosse($game);
                Assert::count(1, $tokenIds, 'token present');

                $game->globals->set(Game::JOB_SUCCESS, 1);
                $game->gamestate->transitions = [];
                $game->stJobResolve();

                Assert::same(
                    $game->getPlayerDiscardName(2),
                    $game->getCardObjectFromDb($mark->Id)->Location,
                    'mark discarded'
                );
                Assert::same('removed', $game->getCardObjectFromDb($tokenIds[0])->Location, 'token removed');
                Assert::same($game->getPlayerHomeName(1), $game->getCardObjectFromDb($harry->Id)->Location, 'Harry home');
                Assert::same(4, (int) $game->players[1]['player_stash'], 'stash +3 bounty');
                Assert::count(1, $game->notifsOfType('tokenRemovedFromGame'), 'token removal notified');
                Assert::same(0, (int) $game->globals->get(Game::JOB_ACTIVE, -1), 'job cleared');
            },

            'Success does nothing to a mark that already left play' => function () {
                $game = $this->game();
                $harry = $this->putHarry($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $this->makeWanted($game, $mark, 1);
                $discard = $game->getPlayerDiscardName(2);
                $game->moveCard($mark->Id, $discard, 2, $mark);
                $mark->Location = $discard;
                $game->updateCardObjectInDb($mark);
                $this->seedResolvingJob($game, $harry, $mark, true);

                $game->stJobResolve();

                Assert::same($discard, $game->getCardObjectFromDb($mark->Id)->Location, 'stays in discard');
                Assert::same(0, (int) $game->globals->get(Game::JOB_ACTIVE, -1), 'job still finishes');
            },

            'A failed job leaves the mark in play and still removes a leftover token' => function () {
                $game = $this->game();
                $harry = $this->putHarry($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE);
                $this->makeWanted($game, $mark, 1);
                $this->seedResolvingJob($game, $harry, $mark, false);
                $token = $game->spawnGunslingerTokenInJobLeaderPosse(1);

                $game->finishJobAfterShootout(false);

                Assert::same(Game::LOCATION_TOWN_SQUARE, $game->getCardObjectFromDb($mark->Id)->Location, 'mark stays');
                Assert::same('removed', $game->getCardObjectFromDb($token->Id)->Location, 'token removed');
                Assert::same(0, (int) $game->globals->get(Game::JOB_ACTIVE, -1), 'job cleared');
            },

            'Used ability stays Used after the job resolves; Nightfall refreshes it' => function () {
                $game = $this->game();
                $harry = $this->putHarry($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, '24086', 2, Game::LOCATION_TOWN_SQUARE);
                $this->makeWanted($game, $mark, 1);
                $action = $this->actionOf($harry);
                $game->actHighNoonActinChosen($action->Id);
                $game->globals->set(Game::JOB_SUCCESS, 1);
                $game->stJobResolve();

                $after = $game->getCardObjectFromDb($harry->Id);
                Assert::true($after->getActionById($action->Id)->Used, 'once per turn');

                $game->world->buildWorld();
                $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
                $game->world->runEvents(true);
                $refreshed = $game->getCardObjectFromDb($harry->Id);
                Assert::false($refreshed->getActionById($action->Id)->Used, 'Nightfall clears Used');
            },
        ];
    }
}
