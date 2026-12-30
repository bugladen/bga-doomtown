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
use Bga\Games\doomtown\cards\dt2\_24093;
use Bga\Games\doomtown\States\dt2\State_24093;

/**
 * Ramiro Mendoza (_24093) — whenever he joins a posse, pay 1 GR or discard him.
 */
class _24093_Test extends TestCase
{
    public function name(): string
    {
        return '_24093 Ramiro Mendoza';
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
        $game->globals->set(Game::JOIN_POSSE_PAY_24093, '');
        $game->globals->set(Game::JOIN_POSSE_24093_RESUME, '');
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->gamestate->jumpedStates = [];
        $game->notify->messages = [];
        $game->eventRows = [];
        $this->setStash($game, 1, 3);
        $this->setStash($game, 2, 3);

        return $game;
    }

    private function setStash(FrameworkActionsGame $game, int $playerId, int $stash): void
    {
        $game->DbQuery(
            "UPDATE player SET player_stash = {$stash} WHERE player_id = {$playerId}"
        );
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
            'Join with stash enqueues pay-or-discard and does not auto-pay' => function () {
                $game = $this->shootoutGame();
                $ramiro = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24093');
                Assert::instanceOf(_24093::class, $ramiro, 'ramiro');

                $game->world->queueEvent(
                    EventFactory::createDudeJoinedPosseEvent($ramiro->Id, 1, 'leader')
                );
                $game->world->runEvents(true);

                $offer = $game->peekJoinPossePay24093();
                Assert::true($offer !== null, 'offer queued');
                Assert::same($ramiro->Id, (int) $offer['dudeId'], 'dude');
                Assert::same(3, $game->getPlayerStash(1), 'stash untouched until choice');
                Assert::same(
                    Game::LOCATION_TOWN_SQUARE,
                    $game->cards->getCard($ramiro->Id)['location'],
                    'still in play'
                );
            },

            'Wrong dude joining does not offer Ramiro choice' => function () {
                $game = $this->shootoutGame();
                $ramiro = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24093');
                $other = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24070');

                $game->world->queueEvent(
                    EventFactory::createDudeJoinedPosseEvent($other->Id, 1, 'leader')
                );
                $game->world->runEvents(true);

                Assert::true($game->peekJoinPossePay24093() === null, 'no offer');
                unset($ramiro);
            },

            'Zero stash auto-discards on join' => function () {
                $game = $this->shootoutGame();
                $this->setStash($game, 1, 0);
                $ramiro = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24093');
                $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$ramiro->Id]));

                $game->world->queueEvent(
                    EventFactory::createDudeJoinedPosseEvent($ramiro->Id, 1, 'leader')
                );
                $game->world->runEvents(true);

                Assert::true($game->peekJoinPossePay24093() === null, 'no window');
                Assert::same(
                    $game->getPlayerDiscardName(1),
                    $game->cards->getCard($ramiro->Id)['location'],
                    'discarded'
                );
                Assert::true(
                    !in_array($ramiro->Id, $game->getPosseIds(Game::SHOOTOUT_LEADER_POSSE), true),
                    'left posse'
                );
            },

            'Pay keeps Ramiro and spends 1 GR' => function () {
                $game = $this->shootoutGame();
                $ramiro = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24093');
                $game->queueJoinPossePay24093($ramiro->Id, 1);
                $game->globals->set(
                    Game::JOIN_POSSE_24093_RESUME,
                    Game::RESUME_24093_SHOOTOUT_FORM_POSSE
                );
                $game->globals->set(Game::SHOOTOUT_FORMING_SIDE, 'leader');

                $ramiro->resolvePay($game);

                Assert::same(2, $game->getPlayerStash(1), 'paid 1');
                Assert::same(
                    Game::LOCATION_TOWN_SQUARE,
                    $game->cards->getCard($ramiro->Id)['location'],
                    'stays in play'
                );
                Assert::true($game->peekJoinPossePay24093() === null, 'cleared');
                Assert::same(['resume'], $game->gamestate->transitions, 'resume');
            },

            'Discard choice removes Ramiro from play and posse' => function () {
                $game = $this->shootoutGame();
                $ramiro = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24093');
                $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$ramiro->Id]));
                $game->queueJoinPossePay24093($ramiro->Id, 1);

                $ramiro->resolveDiscard($game);

                Assert::same(3, $game->getPlayerStash(1), 'stash unchanged');
                Assert::same(
                    $game->getPlayerDiscardName(1),
                    $game->cards->getCard($ramiro->Id)['location'],
                    'discarded'
                );
                Assert::true(
                    !in_array($ramiro->Id, $game->getPosseIds(Game::SHOOTOUT_LEADER_POSSE), true),
                    'left posse'
                );
                Assert::same(['resume'], $game->gamestate->transitions, 'resume');
            },

            'Pay rejected when stash is empty' => function () {
                $game = $this->shootoutGame();
                $this->setStash($game, 1, 0);
                $ramiro = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24093');
                $game->queueJoinPossePay24093($ramiro->Id, 1);

                $threw = false;
                try {
                    $ramiro->resolvePay($game);
                } catch (\Bga\GameFramework\UserException $e) {
                    $threw = true;
                }
                Assert::true($threw, 'pay rejected');
                Assert::same(0, $game->getPlayerStash(1), 'stash');
            },

            'Auto-join as leader with stash opens the choice before the panel' => function () {
                $game = $this->shootoutGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24093');
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24071');
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
                $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);

                $game->stShootoutBegin();

                Assert::true($game->peekJoinPossePay24093() !== null, 'offer');
                Assert::same(
                    [States::JOIN_POSSE_24093],
                    $game->gamestate->jumpedStates,
                    'choice window'
                );
                Assert::count(0, $game->notifsOfType('shootoutStarted'), 'panel waits');
                Assert::true(
                    in_array($mark->Id, $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), true),
                    'mark seeded but join trait not yet fired'
                );
            },

            'Paying after leader auto-join continues mark join and opens the panel' => function () {
                $game = $this->shootoutGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24093');
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24071');
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
                $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);
                $game->stShootoutBegin();

                $leader->resolvePay($game);
                $game->st24093Resume();

                Assert::same(2, $game->getPlayerStash(1), 'paid');
                Assert::count(1, $game->notifsOfType('shootoutStarted'), 'panel');
                Assert::true(
                    in_array($leader->Id, $game->getPosseIds(Game::SHOOTOUT_LEADER_POSSE), true),
                    'leader stays'
                );
                Assert::same(['resume', 'shootoutFormLeader'], $game->gamestate->transitions, 'form');
            },

            'Zero-stash leader auto-join ends the shootout before choose shooters' => function () {
                $game = $this->shootoutGame();
                $this->setStash($game, 1, 0);
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24093');
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24071');
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
                $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);

                $game->stShootoutBegin();

                Assert::same([], $game->getPosseIds(Game::SHOOTOUT_LEADER_POSSE), 'leader posse empty');
                Assert::true(
                    in_array($mark->Id, $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), true),
                    'mark still seeded'
                );
                Assert::count(0, $game->notifsOfType('shootoutStarted'), 'panel never opens');
                Assert::same(['end'], $game->gamestate->transitions, 'shootout ends');
            },

            'Discarding leader Ramiro after the choice ends the shootout on resume' => function () {
                $game = $this->shootoutGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24093');
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24071');
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
                $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);
                $game->stShootoutBegin();

                $leader->resolveDiscard($game);
                $game->st24093Resume();

                Assert::same([], $game->getPosseIds(Game::SHOOTOUT_LEADER_POSSE), 'leader posse empty');
                Assert::count(0, $game->notifsOfType('shootoutStarted'), 'panel never opens');
                Assert::same(['resume', 'shootoutEnd'], $game->gamestate->transitions, 'resume ends shootout');
            },

            'actJoinPosse opens the choice for a backup Ramiro' => function () {
                $game = $this->shootoutGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24070');
                $ramiro = $this->putDude($game, 1, $game->getPlayerHomeName(1), '24093');
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24071');
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
                $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);
                $game->stShootoutBegin();
                $game->gamestate->transitions = [];
                $game->gamestate->jumpedStates = [];
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;
                $game->globals->set(Game::SHOOTOUT_FORMING_SIDE, 'leader');

                $game->actJoinPosse($ramiro->Id);

                Assert::true($game->peekJoinPossePay24093() !== null, 'offer');
                Assert::same(
                    [States::JOIN_POSSE_24093],
                    $game->gamestate->jumpedStates,
                    'choice window'
                );
                Assert::true(
                    in_array($ramiro->Id, $game->getPosseIds(Game::SHOOTOUT_LEADER_POSSE), true),
                    'joined before paying'
                );
            },

            'State zombie pays when the stash can cover 1 GR' => function () {
                $game = $this->shootoutGame();
                $ramiro = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24093');
                $game->queueJoinPossePay24093($ramiro->Id, 1);
                $state = new State_24093($game);

                $state->zombie(1);

                Assert::same(2, $game->getPlayerStash(1), 'zombie paid');
                Assert::same(
                    Game::LOCATION_TOWN_SQUARE,
                    $game->cards->getCard($ramiro->Id)['location'],
                    'kept'
                );
            },

            'Job leader join with stash opens the choice before jobStarted' => function () {
                $game = $this->shootoutGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24093');
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24071');
                $game->globals->set(Game::JOB_LEADER_ID, $leader->Id);
                $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
                $game->globals->set(Game::JOB_MARK_LOCATION, Game::LOCATION_TOWN_SQUARE);

                $game->beginJobAfterMarkEffects();

                Assert::true($game->peekJoinPossePay24093() !== null, 'offer');
                Assert::same(
                    [States::JOIN_POSSE_24093],
                    $game->gamestate->jumpedStates,
                    'choice window'
                );
                Assert::count(0, $game->notifsOfType('jobStarted'), 'job start waits');
            },
        ];
    }
}
