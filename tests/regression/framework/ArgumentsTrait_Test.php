<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;

class ArgumentsTrait_Test extends TestCase
{
    public function name(): string
    {
        return 'ArgumentsTrait';
    }

    public function tests(): array
    {
        return [
            'argDeckPicker lists both starters when none taken' => function () {
                $game = new FrameworkActionsGame();
                $args = $game->argDeckPicker();
                Assert::count(2, $args['availableDecks'], 'both available');
                Assert::count(0, $args['takenDecks'], 'no taken decks');
                Assert::count(0, $args['takenGangs'], 'no taken gangs');
            },

            'argDeckPicker hides decks whose gang is taken' => function () {
                $game = new FrameworkActionsGame();
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                $args = $game->argDeckPicker();
                Assert::count(1, $args['availableDecks'], 'one left');
                Assert::same('SDLawDogs', $args['availableDecks'][0]['id'], 'law dogs');
                Assert::same(['SDSloaneGang' => 1], $args['takenDecks'], 'taken decks');
                Assert::same(['Outlaws' => 1], $args['takenGangs'], 'taken gangs');
            },
        ];
    }
}
