<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;

/**
 * Wanted-status edges: EventDudeBecameWanted / EventDudeNoLongerWanted and the
 * dudeWantedChanged + private handCostsChanged notifies that keep hand prices live
 * (Jessica _24090 is the first card whose hand cost depends on wanted dudes).
 *
 * Fixtures: 24078 Allie, 24085 Baker (any dude works); 24090 Jessica in hand.
 */
class DudeWanted_Test extends TestCase
{
    public function name(): string
    {
        return 'DudeWanted events';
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

    /** @return list<array<string, mixed>> */
    private function wantedNotifs(FrameworkActionsGame $game): array
    {
        return $game->notifsOfType('dudeWantedChanged');
    }

    /** Last private handCostsChanged payload for $playerId, keyed by card id. */
    private function lastHandCosts(FrameworkActionsGame $game, int $playerId): ?array
    {
        $found = null;
        foreach ($game->notifsOfType('handCostsChanged') as $m) {
            if ($m['channel'] === 'player:' . $playerId) {
                $found = [];
                foreach ($m['args']['costs'] as $entry) {
                    $found[(int) $entry['id']] = $entry['effectiveCost'];
                }
            }
        }

        return $found;
    }

    public function tests(): array
    {
        return [
            'First bounty fires Became-wanted once and syncs hand costs privately' => function () {
                $game = $this->game();
                $jessica = $game->createCardInLocation('24090', $game->getPlayerHandName(1), 1, 1);
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);

                $game->addBountyToDude($dude, 1);
                $game->world->runEvents(true);

                $wanted = $this->wantedNotifs($game);
                Assert::count(1, $wanted, 'one status notify');
                Assert::true($wanted[0]['args']['wanted'], 'became wanted');
                Assert::same($dude->Id, (int) $wanted[0]['args']['card_id'], 'which dude');
                Assert::same(1, (int) $wanted[0]['args']['controller_id'], 'controller');
                Assert::same('all', $wanted[0]['channel'], 'public');

                $costs = $this->lastHandCosts($game, 1);
                Assert::true($costs !== null, 'private hand costs sent to the controller');
                Assert::same(9, $costs[$jessica->Id], 'Jessica 10 → 9');
                Assert::true($this->lastHandCosts($game, 2) === null, 'opponent gets nothing');
            },

            'Extra bounty on an already-wanted dude does not re-fire' => function () {
                $game = $this->game();
                $game->createCardInLocation('24090', $game->getPlayerHandName(1), 1, 1);
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);

                $game->addBountyToDude($dude, 1);
                $game->world->runEvents(true);
                $game->addBountyToDude($dude, 2);
                $game->world->runEvents(true);

                Assert::count(1, $this->wantedNotifs($game), 'only the 0 → wanted edge');
                Assert::same(3, (int) $game->getCardObjectFromDb($dude->Id)->Bounty, 'bounty still stacks');
            },

            'Zero or negative amount is a no-op' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);

                $game->addBountyToDude($dude, 0);
                $game->world->runEvents(true);

                Assert::count(0, $this->wantedNotifs($game), 'no notify');
                Assert::same(0, (int) $game->getCardObjectFromDb($dude->Id)->Bounty, 'unchanged');
            },

            'Aceing a wanted dude fires No-longer-wanted and restores the printed cost' => function () {
                $game = $this->game();
                $jessica = $game->createCardInLocation('24090', $game->getPlayerHandName(1), 1, 1);
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $game->addBountyToDude($dude, 2);
                $game->world->runEvents(true);
                $game->notify->messages = [];

                $game->aceDudeFromPlayByEffect(
                    $game->getCardObjectFromDb($dude->Id),
                    2,
                    0
                );

                $wanted = $this->wantedNotifs($game);
                Assert::count(1, $wanted, 'one status notify');
                Assert::false($wanted[0]['args']['wanted'], 'no longer wanted');
                Assert::same(0, (int) $wanted[0]['args']['bounty'], 'bounty cleared in payload');
                Assert::same(1, (int) $wanted[0]['args']['controller_id'], 'controller kept');
                $costs = $this->lastHandCosts($game, 1);
                Assert::true($costs !== null && array_key_exists($jessica->Id, $costs), 'costs resent');
                Assert::true($costs[$jessica->Id] === null, 'printed cost applies again (null)');
            },

            'Discarding a wanted dude also fires No-longer-wanted' => function () {
                $game = $this->game();
                $game->createCardInLocation('24090', $game->getPlayerHandName(1), 1, 1);
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $game->addBountyToDude($dude, 1);
                $game->world->runEvents(true);
                $game->notify->messages = [];

                $game->world->queueEvent(EventFactory::createDudeDiscardedEvent(
                    1,
                    $dude->Id,
                    Game::LOCATION_TOWN_SQUARE,
                    0,
                    true
                ));
                $game->world->runEvents(true);

                $wanted = $this->wantedNotifs($game);
                Assert::count(1, $wanted, 'one status notify');
                Assert::false($wanted[0]['args']['wanted'], 'no longer wanted');
            },

            'Generic discard-from-play of a wanted dude fires No-longer-wanted' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $game->addBountyToDude($dude, 1);
                $game->world->runEvents(true);
                $game->notify->messages = [];

                $game->world->queueEvent(EventFactory::createCardDiscardedFromPlayEvent(
                    1,
                    $dude->Id,
                    Game::LOCATION_TOWN_SQUARE
                ));
                $game->world->runEvents(true);

                Assert::count(1, $this->wantedNotifs($game), 'status edge fired');
            },

            'Dude leaving play without bounty fires nothing' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);

                $game->world->queueEvent(EventFactory::createDudeAcedEvent(
                    1,
                    $dude->Id,
                    Game::LOCATION_TOWN_SQUARE
                ));
                $game->world->runEvents(true);

                Assert::count(0, $this->wantedNotifs($game), 'not wanted → no edge');
                Assert::count(0, $game->notifsOfType('handCostsChanged'), 'no hand sync');
            },

            'Two wanted dudes: losing one steps the cost back up by one' => function () {
                $game = $this->game();
                $jessica = $game->createCardInLocation('24090', $game->getPlayerHandName(1), 1, 1);
                $a = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $b = $this->putDude($game, '24085', 1, Game::LOCATION_TOWN_SQUARE);
                $game->addBountyToDude($a, 1);
                $game->addBountyToDude($b, 1);
                $game->world->runEvents(true);
                Assert::same(8, $this->lastHandCosts($game, 1)[$jessica->Id], 'two wanted → 8');

                $game->aceDudeFromPlayByEffect($game->getCardObjectFromDb($a->Id), 2, 0);

                Assert::same(9, $this->lastHandCosts($game, 1)[$jessica->Id], 'one wanted left → 9');
            },

            'Private shootout bounty goes through the wanted edge' => function () {
                $game = $this->game();
                $jessica = $game->createCardInLocation('24090', $game->getPlayerHandName(1), 1, 1);
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);

                // Player 2's home is Private and player 1 does not own it.
                $game->applyPrivateShootoutBounty($dude, $game->getPlayerHomeName(2));

                Assert::count(1, $game->notifsOfType('dudeBountyChanged'), 'log notify kept');
                $wanted = $this->wantedNotifs($game);
                Assert::count(1, $wanted, 'status edge fired');
                Assert::true($wanted[0]['args']['wanted'], 'became wanted');
                Assert::same(9, $this->lastHandCosts($game, 1)[$jessica->Id], 'hand repriced');
            },
        ];
    }
}
