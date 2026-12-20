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
use Bga\Games\doomtown\world\events\EventCardControlChanged;

/**
 * EventCardControlChanged — ModifiedControl amount deltas via LocationTrait
 * choke points (Dude Bonus/Turn helpers + commitCardControlChange for Dude/Deed).
 * Client dudeControlChanged notifies stay caller-owned.
 */
class CardControl_Test extends TestCase
{
    public function name(): string
    {
        return 'CardControl events';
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
        $outfit = $game->createCardInLocation('24012', $game->getPlayerHomeName(1), 1, 1);
        $game->players[1]['outfit_card_id'] = $outfit->Id;

        return $game;
    }

    private function putDude(FrameworkActionsGame $game, string $code, int $playerId, string $location): Dude
    {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::instanceOf(Dude::class, $dude, 'dude');
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    /**
     * @return Dude&object{controlChanged: list<EventCardControlChanged>}
     */
    private function controlSpy(FrameworkActionsGame $game): Dude
    {
        $spy = new class extends Dude {
            /** @var list<EventCardControlChanged> */
            public array $controlChanged = [];

            public function handleEvent(Event $event): void
            {
                parent::handleEvent($event);
                if ($event instanceof EventCardControlChanged) {
                    $this->controlChanged[] = $event;
                }
            }
        };
        $spy->Id = 999091;
        $spy->ControllerId = 1;
        $spy->OwnerId = 1;
        $spy->Location = Game::LOCATION_TOWN_SQUARE;
        // WHY: build first — an unbuilt world wipes ad-hoc cards on commit / queueEvent.
        $game->world->buildWorld();
        $game->world->addCardToWorld($spy);

        return $spy;
    }

    public function tests(): array
    {
        return [
            'addBonusControlToDude fires ControlChanged' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $spy = $this->controlSpy($game);

                $game->addBonusControlToDude($dude, 1, $dude->Id);
                $game->world->runEvents(true);

                Assert::same(1, (int) $game->getCardObjectFromDb($dude->Id)->BonusControl, 'bonus');
                Assert::same(1, (int) $game->getCardObjectFromDb($dude->Id)->ModifiedControl, 'modified');
                Assert::count(1, $spy->controlChanged, 'ControlChanged once');
                Assert::same(0, $spy->controlChanged[0]->previousControl, 'from 0');
                Assert::same(1, $spy->controlChanged[0]->control, 'to 1');
                Assert::same($dude->Id, $spy->controlChanged[0]->cardId, 'card');
                Assert::same($dude->Id, $spy->controlChanged[0]->sourceId, 'source');
            },

            'Stacking BonusControl re-fires ControlChanged' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $spy = $this->controlSpy($game);

                $game->addBonusControlToDude($dude, 1);
                $game->world->runEvents(true);
                $spy->controlChanged = [];
                $game->addBonusControlToDude($game->getCardObjectFromDb($dude->Id), 1);
                $game->world->runEvents(true);

                Assert::same(2, (int) $game->getCardObjectFromDb($dude->Id)->BonusControl, 'stacked');
                Assert::count(1, $spy->controlChanged, 'second delta');
                Assert::same(1, $spy->controlChanged[0]->previousControl, 'from 1');
                Assert::same(2, $spy->controlChanged[0]->control, 'to 2');
            },

            'setBonusControlOnDude absolute replace fires ControlChanged' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $spy = $this->controlSpy($game);

                $game->setBonusControlOnDude($dude, 3, 0, true);
                $game->world->runEvents(true);
                Assert::count(1, $spy->controlChanged, 'set fires');
                Assert::same(3, $spy->controlChanged[0]->control, 'to 3');

                $spy->controlChanged = [];
                $game->setBonusControlOnDude($game->getCardObjectFromDb($dude->Id), 0, 0, true);
                $game->world->runEvents(true);

                Assert::count(1, $spy->controlChanged, 'clear fires');
                Assert::same(3, $spy->controlChanged[0]->previousControl, 'from 3');
                Assert::same(0, $spy->controlChanged[0]->control, 'to 0');
            },

            'setBonusControlOnDude no-op when unchanged' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $spy = $this->controlSpy($game);

                $game->setBonusControlOnDude($dude, 0, 0, true);
                $game->world->runEvents(true);

                Assert::count(0, $spy->controlChanged, 'no delta');
            },

            'addTurnControlToDude then clearTurnControlOnDude fire both edges' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, '24081', 1, Game::LOCATION_TOWN_SQUARE);
                $spy = $this->controlSpy($game);

                $game->addTurnControlToDude($dude, 1, Game::LOCATION_TOWN_SQUARE, $dude->Id);
                $game->world->runEvents(true);
                Assert::count(1, $spy->controlChanged, 'grant');
                Assert::same(1, $spy->controlChanged[0]->control, 'to 1');

                $spy->controlChanged = [];
                $removed = $game->clearTurnControlOnDude($game->getCardObjectFromDb($dude->Id), 0);
                $game->world->runEvents(true);

                Assert::same(1, $removed, 'removed');
                Assert::count(1, $spy->controlChanged, 'clear');
                Assert::same(1, $spy->controlChanged[0]->previousControl, 'from 1');
                Assert::same(0, $spy->controlChanged[0]->control, 'to 0');
            },

            'Nightfall endTurnControlForPlayer queues ControlChanged' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, '24081', 1, Game::LOCATION_TOWN_SQUARE);
                $spy = $this->controlSpy($game);

                $game->addTurnControlToDude($dude, 1, '', $dude->Id);
                $game->world->runEvents(true);
                $spy->controlChanged = [];
                $game->notify->messages = [];

                $game->endTurnControlForPlayer(1);
                $game->world->runEvents(true);

                Assert::same(0, (int) $game->getCardObjectFromDb($dude->Id)->TurnControl, 'cleared');
                Assert::count(1, $spy->controlChanged, 'Nightfall ControlChanged');
                Assert::same(0, $spy->controlChanged[0]->control, 'to 0');
                Assert::count(1, $game->notifsOfType('dudeControlChanged'), 'loss notify kept');
            },

            'Leaving a TurnControl-bound location fires ControlChanged via moveCard' => function () {
                $game = $this->game();
                $deed = $game->createCardInLocation('24105', $game->getPlayerHomeName(1), 1, 1);
                $deedLoc = $game->getDeedLocationName($deed->Id);
                $dude = $this->putDude($game, '24081', 1, $deedLoc);
                $spy = $this->controlSpy($game);

                $game->addTurnControlToDude($dude, 1, $deedLoc, $dude->Id);
                $game->world->runEvents(true);
                $spy->controlChanged = [];
                $game->notify->messages = [];

                $game->moveCard($dude->Id, Game::LOCATION_TOWN_SQUARE, 1);
                $game->world->runEvents(true);

                Assert::same(0, (int) $game->getCardObjectFromDb($dude->Id)->TurnControl, 'cleared');
                Assert::count(1, $spy->controlChanged, 'leave-location ControlChanged');
                Assert::same(0, $spy->controlChanged[0]->control, 'to 0');
                Assert::count(1, $game->notifsOfType('dudeControlChanged'), 'loss notify');
            },

            'Deed ModifiedControl commit fires ControlChanged' => function () {
                $game = $this->game();
                $deed = $game->createCardInLocation('24105', $game->getPlayerHomeName(1), 1, 1);
                Assert::instanceOf(Deed::class, $deed, 'deed');
                $game->world->addCardToWorld($deed);
                $spy = $this->controlSpy($game);

                $previous = (int) $deed->ModifiedControl;
                $deed->ModifiedControl = $previous + 1;
                $game->commitCardControlChange($deed, $previous, $deed->Id);
                $game->world->runEvents(true);

                Assert::same($previous + 1, (int) $game->getCardObjectFromDb($deed->Id)->ModifiedControl, 'persisted');
                Assert::count(1, $spy->controlChanged, 'deed ControlChanged');
                Assert::same($deed->Id, $spy->controlChanged[0]->cardId, 'card is deed');
                Assert::same($previous, $spy->controlChanged[0]->previousControl, 'from printed');
                Assert::same($previous + 1, $spy->controlChanged[0]->control, 'to bumped');
                Assert::same($deed->Id, $spy->controlChanged[0]->sourceId, 'source');
            },

            'Negative control modifier floors Dude ModifiedControl at 0' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, '24070', 1, Game::LOCATION_TOWN_SQUARE);

                $game->addTurnControlToDude($dude, -1, '', 0);
                $game->world->runEvents(true);

                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::same(-1, (int) $fresh->TurnControl, 'raw TurnControl preserved');
                Assert::same(0, (int) $fresh->ModifiedControl, 'ModifiedControl floors at 0');
                Assert::same(0, $game->getTotalControlForPlayer(1), 'player total control never goes negative');
            },
        ];
    }
}
