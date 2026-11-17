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
                Assert::count(0, $game->notifsOfType('deckChosen'), 'no public announce yet');
                $private = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $m) => $m['channel'] === 'player:1' && $m['type'] === 'message'
                ));
                Assert::count(1, $private, 'private confirm');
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

            'actPickDeck allows the same starter as another player' => function () {
                $game = new FrameworkActionsGame();
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                $game->currentPlayerId = 2;

                $game->actPickDeck('starter', 'SDSloaneGang');

                $deck = json_decode($game->players[2]['deck_source']);
                Assert::same('SDSloaneGang', $deck->id, 'same starter');
                Assert::same('24012', $game->players[2]['player_outfit'], 'outfit');
            },

            'actConfirmGamblin releases the player toward gamblinDone' => function () {
                $game = new FrameworkActionsGame();
                $game->currentPlayerId = 1;
                $game->actConfirmGamblin();
                Assert::same(
                    [['playerId' => 1, 'transition' => 'gamblinDone']],
                    $game->gamestate->nonMultiactive,
                    'released'
                );
            },

            'actReactionForState returns to events hub via done' => function () {
                $game = new FrameworkActionsGame();
                $game->gamestate->transitions = [];
                $game->actReactionForState('pass');
                Assert::same(['done'], $game->gamestate->transitions, 'done');
            },

            'actPayForReaction returns to events hub via paid' => function () {
                $game = new FrameworkActionsGame();
                $game->gamestate->transitions = [];
                $game->actPayForReaction('[]');
                Assert::same(['paid'], $game->gamestate->transitions, 'paid');
            },

            'actBack returns to reaction picker' => function () {
                $game = new FrameworkActionsGame();
                $game->gamestate->transitions = [];
                $game->actBack();
                Assert::same(['back'], $game->gamestate->transitions, 'back');
            },

            'actChooseNextReaction resumes events hub' => function () {
                $game = new FrameworkActionsGame();
                $game->gamestate->transitions = [];
                $game->actChooseNextReaction('[]');
                Assert::same([''], $game->gamestate->transitions, 'empty transition');
            },
        ];
    }
}
