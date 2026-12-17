<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24122;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventCardControlChanged;

/**
 * Cattle Market (_24122) — another Ranch → +1 CP; dudes here → +3 value.
 */
class _24122_Test extends TestCase
{
    public function name(): string
    {
        return '_24122 Cattle Market';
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
        $game->players[1]['player_stash'] = 10;
        $game->players[2]['player_stash'] = 10;

        return $game;
    }

    private function putCattleMarket(FrameworkActionsGame $game, int $playerId): _24122
    {
        $location = $game->getPlayerStreetLeftName($playerId);
        $deed = $game->createCardInLocation('24122', $location, $playerId, $playerId);
        Assert::instanceOf(_24122::class, $deed, 'cattle market');
        $order = (int) $game->cards->countCardsInLocation($location);
        $game->moveCard($deed->Id, $location, max(1, $order), $deed);
        $deed->Booted = false;
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);

        return $deed;
    }

    private function putRanch(
        FrameworkActionsGame $game,
        int $playerId,
        string $code = '24114',
        string $side = 'right'
    ): Deed {
        $location = $side === 'right'
            ? $game->getPlayerStreetRightName($playerId)
            : $game->getPlayerStreetLeftName($playerId);
        $deed = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::instanceOf(Deed::class, $deed, 'ranch');
        Assert::true($deed->hasKeyword('Ranch'), 'ranch keyword');
        $order = (int) $game->cards->countCardsInLocation($location);
        $game->moveCard($deed->Id, $location, max(1, $order), $deed);
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);

        return $deed;
    }

    private function putDude(
        FrameworkActionsGame $game,
        int $playerId,
        string $location,
        string $code = '24070'
    ): Dude {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'dude');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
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
        $spy->Id = 999122;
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
            'Constructor stats match DTDB (Cost 3 / Control 0 / Production 2)' => function () {
                $deed = new _24122();
                Assert::same(3, $deed->Cost, 'cost');
                Assert::same(0, $deed->Control, 'control');
                Assert::same(2, $deed->Production, 'production');
                Assert::same(0, $deed->ModifiedControl, 'modified control');
                Assert::true($deed->hasKeyword('Private'), 'Private');
                Assert::true($deed->hasKeyword('Ranch'), 'Ranch');
            },

            'Alone: no ability CP' => function () {
                $game = $this->game();
                $market = $this->putCattleMarket($game, 1);
                $game->refreshDeedAbilityControl($market, $market->Id);
                $fresh = $game->getCardObjectFromDb($market->Id);
                Assert::instanceOf(_24122::class, $fresh, 'fresh');
                Assert::same(0, (int) $fresh->ModifiedControl, 'no other ranch');
                Assert::same(0, (int) $fresh->AppliedAbilityControlBonus, 'bonus 0');
            },

            'Another Ranch in play grants +1 CP and ControlChanged' => function () {
                $game = $this->game();
                $market = $this->putCattleMarket($game, 1);
                $this->putRanch($game, 1);
                $spy = $this->controlSpy($game);

                $game->refreshDeedAbilityControl($market, $market->Id);
                $game->world->runEvents(true);

                $fresh = $game->getCardObjectFromDb($market->Id);
                Assert::same(1, (int) $fresh->ModifiedControl, 'cp');
                Assert::same(1, (int) $fresh->AppliedAbilityControlBonus, 'bonus');
                Assert::count(1, $spy->controlChanged, 'ControlChanged');
                Assert::same(0, $spy->controlChanged[0]->previousControl, 'from 0');
                Assert::same(1, $spy->controlChanged[0]->control, 'to 1');
                Assert::count(1, $game->notifsOfType('deedControlPointsChanged'), 'client notify');
            },

            'Two Cattle Markets each see the other' => function () {
                $game = $this->game();
                $a = $this->putCattleMarket($game, 1);
                $bLocation = $game->getPlayerStreetRightName(1);
                $b = $game->createCardInLocation('24122', $bLocation, 1, 1);
                Assert::instanceOf(_24122::class, $b, 'second market');
                $game->moveCard($b->Id, $bLocation, 1, $b);
                $game->updateCardObjectInDb($b);
                $game->world->addCardToWorld($b);

                $game->refreshAllDeedAbilityControl();
                Assert::same(1, (int) $game->getCardObjectFromDb($a->Id)->ModifiedControl, 'a');
                Assert::same(1, (int) $game->getCardObjectFromDb($b->Id)->ModifiedControl, 'b');
            },

            'Losing the last other Ranch clears +1 CP' => function () {
                $game = $this->game();
                $market = $this->putCattleMarket($game, 1);
                $ranch = $this->putRanch($game, 1);
                $game->refreshDeedAbilityControl($market, $market->Id);
                $game->world->runEvents(true);
                Assert::same(1, (int) $game->getCardObjectFromDb($market->Id)->ModifiedControl, 'had cp');

                $game->notify->messages = [];
                $game->world->queueEvent(EventFactory::createCardDiscardedFromPlayEvent(
                    1,
                    $ranch->Id,
                    $ranch->Location,
                    0
                ));
                $game->world->runEvents(true);

                Assert::same(0, (int) $game->getCardObjectFromDb($market->Id)->ModifiedControl, 'cleared');
                Assert::count(1, $game->notifsOfType('deedControlPointsChanged'), 'loss notify');
            },

            'actBuildDeed with Ranch already in play ships ModifiedControl 1' => function () {
                $game = $this->game();
                $this->putRanch($game, 1);
                $hand = $game->getPlayerHandName(1);
                $market = $game->createCardInLocation('24122', $hand, 1, 1);
                Assert::instanceOf(_24122::class, $market, 'hand market');
                $game->updateCardObjectInDb($market);
                $game->world->addCardToWorld($market);

                $game->actBuildDeed($market->Id, 'left');

                $fresh = $game->getCardObjectFromDb($market->Id);
                Assert::same(1, (int) $fresh->ModifiedControl, 'built with ranch');
                $play = $game->notifsOfType('playDeed');
                Assert::count(1, $play, 'playDeed');
                Assert::same(1, (int) ($play[0]['args']['control_gained'] ?? -1), 'control_gained');
            },

            'Dudes at Cattle Market get +3 on ModifiedValue and grit' => function () {
                $game = $this->game();
                $market = $this->putCattleMarket($game, 1);
                $seat = $game->getDeedLocationName($market->Id);
                // Allie Campbell: Rank 5 (code 24078)
                $dude = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24078');
                $printed = (int) ($dude->Rank ?? 0);
                Assert::same($printed, (int) $dude->ModifiedValue, 'TS baseline');

                // moveCard → refreshDudeLocationValue persists ModifiedValue + ValueChanged
                $game->notify->messages = [];
                $game->moveCard($dude->Id, $seat, $market->Id);
                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::instanceOf(Dude::class, $fresh, 'fresh dude');
                Assert::same($printed + 3, (int) $fresh->ModifiedValue, 'ModifiedValue +3');
                Assert::same(3, (int) $fresh->AppliedLocationValueBonus, 'applied bonus');
                Assert::same($printed + 3, $fresh->getInPlayValue($game), 'getInPlayValue');
                Assert::count(1, $game->notifsOfType('cardValueChanged'), 'hover notify');

                $props = $fresh->getPropertyArray($game);
                Assert::same($printed + 3, (int) $props['modifiedValue'], 'hover modifiedValue');
                Assert::same($printed + 3, (int) $props['inPlayValue'], 'hover inPlayValue');

                $grit = $fresh->getGrit($game);
                $expectedGrit = min(13, max(1, $printed + 3))
                    + max(0, (int) $fresh->ModifiedBullets)
                    + max(0, (int) $fresh->ModifiedInfluence);
                Assert::same($expectedGrit, $grit, 'grit includes location value');
            },

            'Leaving Cattle Market clears location bonus from ModifiedValue' => function () {
                $game = $this->game();
                $market = $this->putCattleMarket($game, 1);
                $seat = $game->getDeedLocationName($market->Id);
                $dude = $this->putDude($game, 1, $seat, '24078');
                $printed = (int) ($dude->Rank ?? 0);
                $game->refreshDudeLocationValue($dude);
                Assert::same($printed + 3, (int) $game->getCardObjectFromDb($dude->Id)->ModifiedValue, 'at market');

                $game->moveCard($dude->Id, Game::LOCATION_TOWN_SQUARE, 1);
                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::same($printed, (int) $fresh->ModifiedValue, 'cleared');
                Assert::same(0, (int) $fresh->AppliedLocationValueBonus, 'applied 0');
            },

            'Dude elsewhere does not get Cattle Market value' => function () {
                $game = $this->game();
                $this->putCattleMarket($game, 1);
                $dude = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24078');
                $printed = (int) ($dude->Rank ?? 0);
                $game->refreshDudeLocationValue($dude);
                Assert::same($printed, (int) $game->getCardObjectFromDb($dude->Id)->ModifiedValue, 'TS no bonus');
            },

            'Private keyword feeds isPrivateLocation' => function () {
                $game = $this->game();
                $market = $this->putCattleMarket($game, 1);
                $seat = $game->getDeedLocationName($market->Id);
                Assert::true($game->isPrivateLocation($seat), 'private seat');
            },

            'getTotalControlForPlayer includes ability CP' => function () {
                $game = $this->game();
                $market = $this->putCattleMarket($game, 1);
                $this->putRanch($game, 1);
                $game->refreshDeedAbilityControl($market, $market->Id);
                Assert::same(1, $game->getTotalControlForPlayer(1), 'panel total');
            },
        ];
    }
}
