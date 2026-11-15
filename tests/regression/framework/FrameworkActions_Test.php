<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;

class FrameworkActions_Test extends TestCase
{
    public function name(): string
    {
        return 'FrameworkActionsTrait';
    }

    public function tests(): array
    {
        return [
            'actPickDeck success writes deck_source and releases player' => function () {
                $game = new FrameworkActionsGame();
                $game->currentPlayerId = 1;

                $game->actPickDeck('starter', 'SDSloaneGang');

                Assert::true($game->players[1]['deck_source'] !== null, 'deck_source set');
                $deck = json_decode($game->players[1]['deck_source']);
                Assert::same('SDSloaneGang', $deck->id, 'id');
                Assert::same('24012', $game->players[1]['player_outfit'], 'outfit');
                Assert::count(1, $game->notifsOfType('deckChosen'), 'notif');
                Assert::same(
                    [['playerId' => 1, 'transition' => 'deckPicked']],
                    $game->gamestate->nonMultiactive,
                    'released'
                );
            },

            'actPickDeck rejects when already chosen' => function () {
                $game = new FrameworkActionsGame();
                $game->currentPlayerId = 1;
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                Assert::throws(
                    fn() => $game->actPickDeck('starter', 'SDLawDogs'),
                    'already chose',
                    'already chosen'
                );
            },

            'actPickDeck rejects non-starter type' => function () {
                $game = new FrameworkActionsGame();
                Assert::throws(
                    fn() => $game->actPickDeck('custom', 'SDSloaneGang'),
                    'Invalid deck type',
                    'type'
                );
            },

            'actPickDeck rejects unknown starter id' => function () {
                $game = new FrameworkActionsGame();
                Assert::throws(
                    fn() => $game->actPickDeck('starter', 'SDMissing'),
                    'Invalid starter deck',
                    'id'
                );
            },

            'actPickDeck rejects taken gang' => function () {
                $game = new FrameworkActionsGame();
                $game->currentPlayerId = 2;
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                Assert::throws(
                    fn() => $game->actPickDeck('starter', 'SDSloaneGang'),
                    'already taken',
                    'gang'
                );
            },
        ];
    }
}
