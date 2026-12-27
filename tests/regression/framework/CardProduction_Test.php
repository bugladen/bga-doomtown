<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventCardProductionChanged;

/**
 * EventCardProductionChanged — ModifiedProduction amount deltas via
 * LocationTrait::refreshDeedAbilityProduction / commitCardProductionChange.
 * Client deedProductionChanged notifies stay caller-owned.
 */
class CardProduction_Test extends TestCase
{
    public function name(): string
    {
        return 'CardProduction events';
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
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];

        return $game;
    }

    private function putDeed(FrameworkActionsGame $game, string $code, int $playerId): Deed
    {
        $location = $game->getPlayerStreetLeftName($playerId);
        $deed = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::instanceOf(Deed::class, $deed, 'deed');
        $game->moveCard($deed->Id, $location, 1, $deed);
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);

        return $deed;
    }

    /**
     * @return Dude&object{productionChanged: list<EventCardProductionChanged>}
     */
    private function productionSpy(FrameworkActionsGame $game): Dude
    {
        $spy = new class extends Dude {
            /** @var list<EventCardProductionChanged> */
            public array $productionChanged = [];

            public function handleEvent(Event $event): void
            {
                parent::handleEvent($event);
                if ($event instanceof EventCardProductionChanged) {
                    $this->productionChanged[] = $event;
                }
            }
        };
        $spy->Id = 999092;
        $spy->ControllerId = 1;
        $spy->OwnerId = 1;
        $spy->Location = Game::LOCATION_TOWN_SQUARE;
        $game->world->buildWorld();
        $game->world->addCardToWorld($spy);

        return $spy;
    }

    public function tests(): array
    {
        return [
            'refreshDeedAbilityProduction fires ProductionChanged on ability gain' => function () {
                $game = $this->game();
                $ranch = $this->putDeed($game, '24117', 1);
                $spy = $this->productionSpy($game);

                $ranch->ModifiedProduction = 1;
                $game->updateCardObjectInDb($ranch);
                // Force a +2 ability edge by writing AppliedAbilityProductionBonus 0
                // and making getAbilityProductionBonus return 2 via two Horses.
                $dude = $game->createCardInLocation('24095', Game::LOCATION_TOWN_SQUARE, 1, 1);
                $attach = $game->getDudeAttachmentLocationName($dude->Id);
                $horseA = $game->createCardInLocation('24155', $attach, 1, 1);
                $horseB = $game->createCardInLocation('24163', $attach, 1, 1);
                $game->world->addCardToWorld($dude);
                $game->world->addCardToWorld($horseA);
                $game->world->addCardToWorld($horseB);

                $game->refreshDeedAbilityProduction($ranch, $ranch->Id);
                $game->world->runEvents(true);

                $fresh = $game->getCardObjectFromDb($ranch->Id);
                Assert::same(3, (int) $fresh->ModifiedProduction, '1+2');
                Assert::count(1, $spy->productionChanged, 'ProductionChanged');
                Assert::same(1, $spy->productionChanged[0]->previousProduction, 'from 1');
                Assert::same(3, $spy->productionChanged[0]->production, 'to 3');
                Assert::same($ranch->Id, $spy->productionChanged[0]->cardId, 'card');
                Assert::same($ranch->Id, $spy->productionChanged[0]->sourceId, 'source');
            },

            'refreshDeedAbilityProduction no-op fires nothing' => function () {
                $game = $this->game();
                $ranch = $this->putDeed($game, '24117', 1);
                $spy = $this->productionSpy($game);

                $game->refreshDeedAbilityProduction($ranch, $ranch->Id);
                $game->world->runEvents(true);

                Assert::count(0, $spy->productionChanged, 'no delta');
            },
        ];
    }
}
