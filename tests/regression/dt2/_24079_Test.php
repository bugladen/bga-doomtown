<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\dt2\_24079;
use Bga\Games\doomtown\cards\dt2\actions\Action_24079;

/**
 * Ike Clanton (_24079) Noon Boot — give a deed Rowdy until after next Production.
 */
class _24079_Test extends TestCase
{
    public function name(): string
    {
        return '_24079 Ike Clanton';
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
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];
        $game->players[1]['player_stash'] = 5;
        $game->players[2]['player_stash'] = 5;

        return $game;
    }

    private function putIke(
        FrameworkActionsGame $game,
        int $playerId,
        string $location
    ): _24079 {
        $dude = $game->createCardInLocation('24079', $location, $playerId, $playerId);
        Assert::instanceOf(_24079::class, $dude, 'ike');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function putDeed(
        FrameworkActionsGame $game,
        int $playerId,
        string $side = 'left',
        string $code = '24114'
    ): Deed {
        $location = $side === 'right'
            ? $game->getPlayerStreetRightName($playerId)
            : $game->getPlayerStreetLeftName($playerId);
        $deed = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::instanceOf(Deed::class, $deed, 'deed');
        $order = (int) $game->cards->countCardsInLocation($location);
        $game->moveCard($deed->Id, $location, max(1, $order), $deed);

        return $deed;
    }

    private function actionOf(_24079 $dude): Action_24079
    {
        foreach ($dude->getActions() as $action) {
            if ($action instanceof Action_24079) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24079 missing');
        throw new \RuntimeException('unreachable');
    }

    public function tests(): array
    {
        return [
            'Action unavailable when Ike booted' => function () {
                $game = $this->game();
                $ike = $this->putIke($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDeed($game, 1);
                $ike->Booted = true;
                $game->updateCardObjectInDb($ike);

                Assert::false(
                    $this->actionOf($game->getCardObjectFromDb($ike->Id))->isAvailableToPlayer(1, $game),
                    'booted'
                );
            },

            'Action unavailable when no deeds in play' => function () {
                $game = $this->game();
                $ike = $this->putIke($game, 1, Game::LOCATION_TOWN_SQUARE);

                Assert::false(
                    $this->actionOf($ike)->isAvailableToPlayer(1, $game),
                    'no deeds'
                );
            },

            'Action available when unbooted with a deed in play' => function () {
                $game = $this->game();
                $ike = $this->putIke($game, 1, $game->getPlayerHomeName(1));
                $deed = $this->putDeed($game, 2);

                Assert::true(
                    $this->actionOf($ike)->isAvailableToPlayer(1, $game),
                    'available'
                );
                $args = $this->actionOf($ike)->getArgsFromAction(
                    $game,
                    States::HIGH_NOON_24079,
                    'highNoon24079'
                );
                Assert::same([$deed->Id], $args['actinDeedIds'], 'deed ids');
            },

            'HIGH_NOON_24079 state id is unique' => function () {
                Assert::same(4024079, States::HIGH_NOON_24079, 'target id');
                Assert::true(
                    States::HIGH_NOON_24079 !== States::HIGH_NOON_24078,
                    'not allie'
                );
                Assert::true(
                    States::HIGH_NOON_24079 !== States::HIGH_NOON_24012,
                    'not sloane'
                );
            },

            'actHighNoonActinChosen enters highNoon24079' => function () {
                $game = $this->game();
                $ike = $this->putIke($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDeed($game, 1);
                $action = $this->actionOf($ike);

                $game->actHighNoonActinChosen($action->Id);

                Assert::same(['24079'], $game->gamestate->transitions, 'transition');
            },

            'Noon resolve boots Ike, stamps Rowdy Condition, Used' => function () {
                $game = $this->game();
                $ike = $this->putIke($game, 1, Game::LOCATION_TOWN_SQUARE);
                $deed = $this->putDeed($game, 2);
                $action = $this->actionOf($ike);

                $action->resolveNoonBoot($game, $deed->Id);

                $ike = $game->getCardObjectFromDb($ike->Id);
                $deed = $game->getCardObjectFromDb($deed->Id);
                Assert::true($ike->Booted, 'booted');
                Assert::true($deed->hasCondition(Game::ROWDY_CONDITION), 'rowdy condition');
                Assert::true($game->isDeedRowdy($deed), 'isDeedRowdy');
                Assert::true($this->actionOf($ike)->Used, 'used');
                Assert::same(['next'], $game->gamestate->transitions, 'advance noon');

                $started = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'condition24079Started'
                ));
                Assert::true($started !== [], 'condition24079Started');
                Assert::same($deed->Id, (int) ($started[0]['args']['cardId'] ?? 0), 'cardId');
            },

            'Reject resolve when deed not in play' => function () {
                $game = $this->game();
                $ike = $this->putIke($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->putDeed($game, 1);
                $action = $this->actionOf($ike);
                $thrown = false;
                try {
                    $action->resolveNoonBoot($game, 999999);
                } catch (\Throwable $e) {
                    $thrown = true;
                }
                Assert::true($thrown, 'rejected');
                $ike = $game->getCardObjectFromDb($ike->Id);
                Assert::false($ike->Booted, 'not booted');
            },

            'Rowdy deed contests control with bullets' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 2);
                $seat = $game->getDeedLocationName($deed->Id);
                // Alice Ike: Inf 2 / Bullets 0. Bob Allie: Inf 0 / Bullets 2.
                $this->putIke($game, 1, $seat);
                $allie = $game->createCardInLocation('24078', $seat, 2, 2);
                $allie->Booted = false;
                $game->updateCardObjectInDb($allie);

                Assert::same(1, $game->resolveDeedControllerId($deed), 'influence Alice');

                $deed->addCondition(Game::ROWDY_CONDITION);
                $game->updateCardObjectInDb($deed);
                Assert::same(2, $game->resolveDeedControllerId($deed), 'rowdy bullets Bob');
            },

            'Printed Rowdy keyword uses bullets without Condition' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 2, 'left', '24115');
                Assert::true($deed->hasKeyword('Rowdy'), 'keyword');
                Assert::true($game->isDeedRowdy($deed), 'isDeedRowdy');

                $seat = $game->getDeedLocationName($deed->Id);
                $this->putIke($game, 1, $seat);
                $allie = $game->createCardInLocation('24078', $seat, 2, 2);
                $allie->Booted = false;
                $game->updateCardObjectInDb($allie);

                Assert::same(2, $game->resolveDeedControllerId($deed), 'bullets Bob');
            },

            'ProductionPhaseEnd clears temporary Rowdy Condition' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                Action_24079::placeRowdyCondition($game, $deed);
                $deed = $game->getCardObjectFromDb($deed->Id);
                Assert::true($deed->hasCondition(Game::ROWDY_CONDITION), 'placed');

                $game->notify->messages = [];
                $game->world->queueEvent(EventFactory::createProductionPhaseEndEvent());
                $game->world->runEvents(true);

                $deed = $game->getCardObjectFromDb($deed->Id);
                Assert::false($deed->hasCondition(Game::ROWDY_CONDITION), 'cleared');
                $ended = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'condition24079Ended'
                ));
                Assert::true($ended !== [], 'condition24079Ended');
            },

            'ProductionPhaseEnd does not strip printed Rowdy keyword' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1, 'left', '24115');
                Action_24079::placeRowdyCondition($game, $deed);

                $game->world->queueEvent(EventFactory::createProductionPhaseEndEvent());
                $game->world->runEvents(true);

                $deed = $game->getCardObjectFromDb($deed->Id);
                Assert::false($deed->hasCondition(Game::ROWDY_CONDITION), 'condition gone');
                Assert::true($deed->hasKeyword('Rowdy'), 'keyword kept');
                Assert::true($game->isDeedRowdy($deed), 'still rowdy');
            },

            'getPropertyArray exposes actions for hover' => function () {
                $game = $this->game();
                $ike = $this->putIke($game, 1, Game::LOCATION_TOWN_SQUARE);
                $props = $ike->getPropertyArray($game);
                Assert::true(isset($props['actions']), 'actions key');
                Assert::same(1, (int) ($props['numberofActions'] ?? 0), 'count');
            },
        ];
    }
}
