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
                Assert::count(0, $game->notifsOfType('deckChosen'), 'no public announce yet');
                Assert::same(
                    [['playerId' => 1, 'transition' => 'deckPicked']],
                    $game->gamestate->nonMultiactive,
                    'released'
                );
            },

            'deckPicker may reuse a starter already chosen' => function () {
                $game = new ZombieTraitGame();
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                $game->runZombieTurn(
                    ['type' => 'multipleactiveplayer', 'name' => 'deckPicker'],
                    2
                );
                Assert::true($game->players[2]['deck_source'] !== null, 'deck written');
                $deck = json_decode($game->players[2]['deck_source']);
                Assert::same('SDSloaneGang', $deck->id, 'same first available');
                Assert::same(
                    [['playerId' => 2, 'transition' => 'deckPicked']],
                    $game->gamestate->nonMultiactive,
                    'released'
                );
            },

            'playerReaction zombie skips via done' => function () {
                $game = new ZombieTraitGame();
                $game->gamestate->transitions = [];
                $game->runZombieTurn(
                    ['type' => 'activeplayer', 'name' => 'playerReaction'],
                    1
                );
                Assert::same(['done'], $game->gamestate->transitions, 'done');
            },

            'playerPayForReaction zombie backs out' => function () {
                $game = new ZombieTraitGame();
                $game->gamestate->transitions = [];
                $game->runZombieTurn(
                    ['type' => 'activeplayer', 'name' => 'playerPayForReaction'],
                    1
                );
                Assert::same(['back'], $game->gamestate->transitions, 'back');
            },

            'highNoonRecruitDude zombie backs out' => function () {
                $game = new ZombieTraitGame();
                $game->gamestate->transitions = [];
                $game->runZombieTurn(
                    ['type' => 'activeplayer', 'name' => 'highNoonRecruitDude'],
                    1
                );
                Assert::same(['back'], $game->gamestate->transitions, 'back');
            },

            'chooseNextReaction zombie resumes events hub' => function () {
                $game = new ZombieTraitGame();
                $game->gamestate->transitions = [];
                $game->runZombieTurn(
                    ['type' => 'activeplayer', 'name' => 'chooseNextReaction'],
                    1
                );
                Assert::same([''], $game->gamestate->transitions, 'empty');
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

            'gamblin auto-confirms without needing a current player' => function () {
                $game = new ZombieTraitGame();
                $game->runZombieTurn(
                    ['type' => 'multipleactiveplayer', 'name' => 'gamblin'],
                    2
                );
                Assert::same(
                    [['playerId' => 2, 'transition' => 'gamblinDone']],
                    $game->gamestate->nonMultiactive,
                    'released'
                );
            },
        ];
    }
}
