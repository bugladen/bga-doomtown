<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\DeckValidator;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\TestCase;

class DeckValidator_Test extends TestCase
{
    public function name(): string
    {
        return 'DeckValidator';
    }

    public function tests(): array
    {
        return [
            'both starter decks validate' => function () {
                $game = new Game();
                foreach ($game->getStarterDeckCatalog() as $deck) {
                    $errors = [];
                    Assert::true(
                        DeckValidator::validate($game, $deck, $errors),
                        $deck->id . ' valid: ' . implode(' ', $errors)
                    );
                }
            },

            'null deck fails' => function () {
                $game = new Game();
                $errors = [];
                Assert::false(DeckValidator::validate($game, null, $errors), 'null');
                Assert::true($errors !== [], 'errors');
            },

            'missing gang fails' => function () {
                $game = new Game();
                $errors = [];
                Assert::false(
                    DeckValidator::validate($game, (object) ['name' => 'X'], $errors),
                    'no gang'
                );
            },

            'invalid gang fails' => function () {
                $game = new Game();
                $errors = [];
                Assert::false(
                    DeckValidator::validate(
                        $game,
                        (object) ['name' => 'X', 'gang' => 'Pirates'],
                        $errors
                    ),
                    'pirates'
                );
                Assert::contains('invalid gang', implode(' ', $errors), 'message');
            },

            'missing outfit fails' => function () {
                $game = new Game();
                $errors = [];
                DeckValidator::validate(
                    $game,
                    (object) ['name' => 'X', 'gang' => 'Outlaws', 'deck' => []],
                    $errors
                );
                Assert::contains('no outfit', implode(' ', $errors), 'outfit');
            },

            'wrong gang outfit fails' => function () {
                $game = new Game();
                $errors = [];
                DeckValidator::validate(
                    $game,
                    (object) [
                        'name' => 'X',
                        'gang' => 'Outlaws',
                        'outfit' => '24009', // Law Dogs outfit
                        'deck' => [],
                    ],
                    $errors
                );
                Assert::contains('does not belong', implode(' ', $errors), 'gang mismatch');
            },

            'outfit in draw deck fails' => function () {
                $game = new Game();
                $deck = $game->findStarterDeckById('SDSloaneGang');
                $bad = json_decode(json_encode($deck));
                $bad->deck[] = (object) ['id' => '24012', 'count' => 1];
                $errors = [];
                Assert::false(DeckValidator::validate($game, $bad, $errors), 'outfit in draw');
                Assert::contains('cannot be included', implode(' ', $errors), 'message');
            },

            'gunslinger token in draw deck fails' => function () {
                // _24261 Gunslinger: "Cannot be included in decks."
                $game = new Game();
                $deck = $game->findStarterDeckById('SDSloaneGang');
                $bad = json_decode(json_encode($deck));
                $bad->deck[] = (object) ['id' => '24261', 'count' => 1];
                $errors = [];
                Assert::false(DeckValidator::validate($game, $bad, $errors), 'token in draw');
                Assert::contains('is a Token', implode(' ', $errors), 'message');
            },

            'ancestor spirit token in draw deck fails' => function () {
                // _24260 Ancestor Spirit: "Cannot be included in decks."
                $game = new Game();
                $deck = $game->findStarterDeckById('SDSloaneGang');
                $bad = json_decode(json_encode($deck));
                $bad->deck[] = (object) ['id' => '24260', 'count' => 1];
                $errors = [];
                Assert::false(DeckValidator::validate($game, $bad, $errors), 'token in draw');
                Assert::contains('is a Token', implode(' ', $errors), 'message');
            },

            'draw deck size must be 52' => function () {
                $game = new Game();
                $errors = [];
                DeckValidator::validate(
                    $game,
                    (object) [
                        'name' => 'X',
                        'gang' => 'Outlaws',
                        'outfit' => '24012',
                        'deck' => [
                            (object) ['id' => '24095', 'count' => 1],
                        ],
                    ],
                    $errors
                );
                Assert::contains('exactly 52', implode(' ', $errors), 'count');
            },

            'duplicate line items fail' => function () {
                $game = new Game();
                $errors = [];
                DeckValidator::validate(
                    $game,
                    (object) [
                        'name' => 'X',
                        'gang' => 'Outlaws',
                        'outfit' => '24012',
                        'deck' => [
                            (object) ['id' => '24095', 'count' => 1],
                            (object) ['id' => '24095', 'count' => 1],
                        ],
                    ],
                    $errors
                );
                Assert::contains('more than one line item', implode(' ', $errors), 'dup');
            },

            'unknown legend fails' => function () {
                $game = new Game();
                $deck = $game->findStarterDeckById('SDSloaneGang');
                $bad = json_decode(json_encode($deck));
                $bad->legend = '24999';
                $errors = [];
                Assert::false(DeckValidator::validate($game, $bad, $errors), 'legend');
                Assert::contains('legend card', implode(' ', $errors), 'message');
            },
        ];
    }
}
