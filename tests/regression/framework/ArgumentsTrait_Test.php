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

            'argChooseStartingDudes puts each hand under _private by player id' => function () {
                $game = new FrameworkActionsGame();
                $game->seedPlayers([
                    1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
                    2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
                ]);
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                $game->setPlayerDeckSource(2, $game->findStarterDeckById('SDLawDogs'));
                $game->buildDecks();
                $game->players[1]['player_available_ghost_rock'] = 17;
                $game->players[2]['player_available_ghost_rock'] = 9;

                foreach ([1, 2] as $playerId) {
                    $hand = $game->getPlayerHandName($playerId);
                    foreach ($game->getStartingChoiceCardsFromDeck($playerId) as $card) {
                        $game->moveCard($card->Id, $hand, $playerId, $card);
                    }
                }

                $game->currentPlayerId = 0;
                $args = $game->argChooseStartingDudes();

                Assert::true(isset($args['_private'][1], $args['_private'][2]), 'both players');
                Assert::same(17, $args['_private'][1]['availableGhostRock'], 'alice GR');
                Assert::same(9, $args['_private'][2]['availableGhostRock'], 'bob GR');
                Assert::true(count($args['_private'][1]['hand']) > 0, 'alice hand');
                Assert::true(count($args['_private'][2]['hand']) > 0, 'bob hand');

                $aliceIds = array_map(
                    static fn(array $c) => (int) $c['id'],
                    $args['_private'][1]['hand']
                );
                $bobIds = array_map(
                    static fn(array $c) => (int) $c['id'],
                    $args['_private'][2]['hand']
                );
                Assert::same([], array_intersect($aliceIds, $bobIds), 'hands stay private');
                Assert::true(!isset($args['hand']), 'no public hand leak');
            },

            'argChooseCoreDeedSide keeps pending deed private per player' => function () {
                $game = new FrameworkActionsGame();
                $game->seedPlayers([
                    1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
                    2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
                ]);
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                $game->setPlayerDeckSource(2, $game->findStarterDeckById('SDLawDogs'));
                $game->buildDecks();

                // Starter catalog lacks Core keywords today — stamp one for the arg path.
                $deed = null;
                foreach ($game->cards->getCardsInLocation($game->getPlayerDeckName(1)) as $row) {
                    $card = $game->getCardObjectFromDb((int) $row['id']);
                    if ($card instanceof \Bga\Games\doomtown\cards\Deed) {
                        $card->Keywords[] = 'Core';
                        $game->updateCardObjectInDb($card);
                        $deed = $card;
                        break;
                    }
                }
                Assert::true($deed instanceof \Bga\Games\doomtown\cards\Deed, 'seeded Core deed');
                $game->setPendingCoreDeed(1, $deed->Id);
                $game->currentPlayerId = 0;

                $args = $game->argChooseCoreDeedSide();
                Assert::true(isset($args['_private'][1], $args['_private'][2]), 'both');
                Assert::same($deed->Id, (int) $args['_private'][1]['deed']['id'], 'alice deed');
                Assert::same(null, $args['_private'][2]['deed'], 'bob has no pending deed');
                Assert::true(!isset($args['deed']), 'no public deed leak');
            },
        ];
    }
}
