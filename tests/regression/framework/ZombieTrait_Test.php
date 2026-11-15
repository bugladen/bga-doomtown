<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\Tests\Harness\ZombieTraitGame;

class ZombieTrait_Test extends TestCase
{
    public function name(): string
    {
        return 'ZombieTrait';
    }

    public function tests(): array
    {
        return [
            'deckPicker auto-picks first available starter' => function () {
                $game = new ZombieTraitGame();
                $game->runZombieTurn(
                    ['type' => 'multipleactiveplayer', 'name' => 'deckPicker'],
                    1
                );
                Assert::true($game->players[1]['deck_source'] !== null, 'deck written');
                $deck = json_decode($game->players[1]['deck_source']);
                Assert::same('SDSloaneGang', $deck->id, 'first available');
                Assert::count(1, $game->notifsOfType('deckChosen'), 'notif');
                Assert::same(
                    [['playerId' => 1, 'transition' => 'deckPicked']],
                    $game->gamestate->nonMultiactive,
                    'released'
                );
            },

            'deckPicker still releases when nothing available' => function () {
                $game = new ZombieTraitGame();
                $game->setPlayerDeckSource(2, $game->findStarterDeckById('SDSloaneGang'));
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDLawDogs'));
                // Re-seed player 3 with no deck; both gangs taken so available is empty.
                $game->seedPlayers([
                    1 => ['player_name' => 'A'],
                    2 => ['player_name' => 'B'],
                    3 => ['player_name' => 'C'],
                ]);
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                $game->setPlayerDeckSource(2, $game->findStarterDeckById('SDLawDogs'));
                $game->runZombieTurn(
                    ['type' => 'multipleactiveplayer', 'name' => 'deckPicker'],
                    3
                );
                Assert::same(null, $game->players[3]['deck_source'], 'no pick');
                Assert::same(
                    [['playerId' => 3, 'transition' => 'deckPicked']],
                    $game->gamestate->nonMultiactive,
                    'still released'
                );
            },

            'activeplayer unsupported states throw feException' => function () {
                $game = new ZombieTraitGame();
                Assert::throws(
                    fn() => $game->runZombieTurn(
                        ['type' => 'activeplayer', 'name' => 'someState'],
                        1
                    ),
                    'Zombie mode not supported',
                    'activeplayer'
                );
            },

            'unknown multiactive state throws feException' => function () {
                $game = new ZombieTraitGame();
                Assert::throws(
                    fn() => $game->runZombieTurn(
                        ['type' => 'multipleactiveplayer', 'name' => 'other'],
                        1
                    ),
                    'Zombie mode not supported',
                    'multiactive'
                );
            },

            'game-type state throws feException' => function () {
                $game = new ZombieTraitGame();
                Assert::throws(
                    fn() => $game->runZombieTurn(
                        ['type' => 'game', 'name' => 'buildTable'],
                        1
                    ),
                    'Zombie mode not supported',
                    'game type'
                );
            },
        ];
    }
}
