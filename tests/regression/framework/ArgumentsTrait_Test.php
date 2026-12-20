<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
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
            'argDeckPicker lists all visible starters' => function () {
                $game = new FrameworkActionsGame();
                $args = $game->argDeckPicker();
                Assert::count(2, $args['availableDecks'], 'visible starters available');
                $ids = array_column($args['availableDecks'], 'id');
                Assert::false(in_array('SDMorganRegulators', $ids, true), 'hidden entrepreneurs omitted');
                Assert::false(in_array('SD108GraciousGifts', $ids, true), 'hidden anarchists omitted');
                Assert::false(in_array('SDSerpentineSyndicate', $ids, true), 'hidden fearmongers omitted');
                Assert::false(in_array('SDSpiritualSociety', $ids, true), 'hidden first peoples omitted');
                Assert::true(!isset($args['takenDecks']), 'no takenDecks');
                Assert::true(!isset($args['takenGangs']), 'no takenGangs');
            },

            'argDeckPicker still lists a starter already chosen by another player' => function () {
                $game = new FrameworkActionsGame();
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                $args = $game->argDeckPicker();
                Assert::count(2, $args['availableDecks'], 'visible starters still available');
                $ids = array_column($args['availableDecks'], 'id');
                Assert::true(in_array('SDSloaneGang', $ids, true), 'sloane still listed');
                Assert::true(in_array('SDLawDogs', $ids, true), 'law dogs listed');
                Assert::false(in_array('SDMorganRegulators', $ids, true), 'hidden entrepreneurs omitted');
                Assert::false(in_array('SD108GraciousGifts', $ids, true), 'hidden anarchists omitted');
                Assert::false(in_array('SDSerpentineSyndicate', $ids, true), 'hidden fearmongers omitted');
                Assert::false(in_array('SDSpiritualSociety', $ids, true), 'hidden first peoples omitted');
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
                $game->players[1]['player_stash'] = 17;
                $game->players[2]['player_stash'] = 9;

                foreach ([1, 2] as $playerId) {
                    $hand = $game->getPlayerHandName($playerId);
                    foreach ($game->getStartingChoiceCardsFromDeck($playerId) as $card) {
                        $game->moveCard($card->Id, $hand, $playerId, $card);
                    }
                }

                $game->currentPlayerId = 0;
                $args = $game->argChooseStartingDudes();

                Assert::true(isset($args['_private'][1], $args['_private'][2]), 'both players');
                Assert::same(17, $args['_private'][1]['stash'], 'alice stash');
                Assert::same(9, $args['_private'][2]['stash'], 'bob stash');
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

            'argGamblin exposes ante publicly and hands privately' => function () {
                $game = new FrameworkActionsGame();
                $game->seedPlayers([
                    1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
                    2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
                ]);
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                $game->setPlayerDeckSource(2, $game->findStarterDeckById('SDLawDogs'));
                $game->buildDecks();
                $game->drawPlayHand(1, 5);
                $game->drawPlayHand(2, 5);
                $game->drawGamblingHand(1, 5);
                $game->drawGamblingHand(2, 5);
                $game->globals->set(Game::ANTE, 2);
                $game->currentPlayerId = 0;

                $args = $game->argGamblin();

                Assert::same(2, $args['ante'], 'public ante');
                Assert::same(5, count($args['_private'][1]['hand']), 'alice play hand');
                Assert::same(5, count($args['_private'][1]['gamblingHand']), 'alice Lowball');
                Assert::same(5, count($args['_private'][2]['gamblingHand']), 'bob Lowball');
                Assert::true(!isset($args['gamblingHand']), 'no public gambling hand leak');
            },

            'argsForStatePrivate returns empty active private args scaffold' => function () {
                $game = new FrameworkActionsGame();
                $args = $game->argsForStatePrivate();
                Assert::true(isset($args['_private']['active']['args']), 'shape');
                Assert::same([], $args['_private']['active']['args'], 'empty until React handlers');
            },

            'argsChooseNextReaction returns empty reactions scaffold' => function () {
                $game = new FrameworkActionsGame();
                $args = $game->argsChooseNextReaction();
                Assert::same([], $args['reactions'], 'empty until choose-next logic');
            },

            'argUpkeepDiscardDudes lists in-play Dudes and Stash' => function () {
                $game = new FrameworkActionsGame();
                $game->seedPlayers([
                    1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
                    2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
                ]);
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                $game->setPlayerDeckSource(2, $game->findStarterDeckById('SDLawDogs'));
                $game->buildDecks();
                $dude = null;
                foreach ($game->cards->getCardsInLocation('Deck-1') as $row) {
                    $card = $game->getCardObjectFromDb((int) $row['id']);
                    if ($card instanceof \Bga\Games\doomtown\cards\Dude) {
                        $game->moveCard($card->Id, 'Home-1', 1, $card);
                        $dude = $card;
                        break;
                    }
                }
                Assert::true($dude !== null, 'dude seated');
                $dude->ModifiedUpkeep = 4;
                $game->updateCardObjectInDb($dude);
                $game->players[1]['player_stash'] = 2;
                $game->players[1]['player_bank_debt'] = 1;
                $game->activePlayerId = 1;

                $args = $game->argUpkeepDiscardDudes();

                Assert::same(1, $args['playerId'], 'active player');
                Assert::same(2, $args['stash'], 'stash');
                Assert::same(1, $args['bankDebt'], 'bank debt');
                Assert::same(4, $args['totalUpkeep'], 'total');
                Assert::count(1, $args['dudes'], 'one dude');
                Assert::same((int) $dude->Id, (int) $args['dudes'][0]['id'], 'dude id');
                Assert::same(4, (int) $args['dudes'][0]['modifiedUpkeep'], 'modified upkeep');
            },

            'argUpkeepDiscardDudes includes other-faction influence in payable upkeep' => function () {
                $game = new FrameworkActionsGame();
                $game->seedPlayers([
                    1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
                    2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
                ]);
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                $game->setPlayerDeckSource(2, $game->findStarterDeckById('SDLawDogs'));
                $game->buildDecks();
                $dude = $game->createCardInLocation('24070', 'Home-1', 1, 1);
                $dude->ModifiedUpkeep = 1;
                $dude->ModifiedInfluence = 2;
                $game->updateCardObjectInDb($dude);
                $game->players[1]['player_stash'] = 2;
                $game->activePlayerId = 1;

                $args = $game->argUpkeepDiscardDudes();

                Assert::same(3, $args['totalUpkeep'], 'base + influence');
                Assert::same(3, (int) $args['dudes'][0]['payableUpkeep'], 'payableUpkeep for panel');
                Assert::same(3, (int) $args['dudes'][0]['modifiedUpkeep'], 'modifiedUpkeep is payable');
                Assert::same(2, (int) $args['dudes'][0]['factionUpkeepSurcharge'], 'surcharge exposed');
                Assert::same(1, (int) $args['dudes'][0]['upkeep'], 'printed upkeep preserved');
            },
        ];
    }
}
