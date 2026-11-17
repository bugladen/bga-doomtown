<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\DeckTraitHost;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Outfit;
use Bga\Games\doomtown\cards\dt2\_24012;
use Bga\Games\doomtown\cards\dt2\_24073;
use Bga\Games\doomtown\cards\dt2\_24261;

class DeckTrait_Test extends TestCase
{
    public function name(): string
    {
        return 'DeckTrait';
    }

    public function tests(): array
    {
        return [
            'pile name helpers' => function () {
                $host = new DeckTraitHost();
                Assert::same('Home-7', $host->getPlayerHomeName(7), 'home');
                Assert::same('Deck-7', $host->getPlayerDeckName(7), 'deck');
                Assert::same('Discard-7', $host->getPlayerDiscardName(7), 'discard');
                Assert::same('BootHill-7', $host->getPlayerBootHillName(7), 'boot hill');
            },

            'getCardClassName maps 24xxxx to dt2' => function () {
                $host = new DeckTraitHost();
                Assert::same(
                    '\\Bga\\Games\\doomtown\\cards\\dt2\\_24012',
                    $host->getCardClassName('24012'),
                    'class'
                );
            },

            'instantiateCard builds typed card with optional id' => function () {
                $host = new DeckTraitHost();
                $card = $host->instantiateCard('24012', 42);
                Assert::instanceOf(_24012::class, $card, 'class');
                Assert::instanceOf(Outfit::class, $card, 'outfit');
                Assert::same(42, $card->Id, 'id');
                Assert::same('24012', $card->Code, 'code');
            },

            'createCardInLocation inserts row, serializes, and seats deck' => function () {
                $host = new DeckTraitHost();
                $card = $host->createCardInLocation('24012', 'Home-1', 1, 1);
                Assert::true($card->Id > 0, 'id assigned');
                Assert::same('Home-1', $card->Location, 'location');
                Assert::same(1, $card->OwnerId, 'owner');
                Assert::same(1, $host->cards->countCardsInLocation('Home-1'), 'deck row');
                $fromDb = $host->getCardObjectFromDb($card->Id);
                Assert::instanceOf(Outfit::class, $fromDb, 'round-trip');
                Assert::same($card->Title, $fromDb->Title, 'title');
            },

            'moveCard syncs deck row and Card->Location' => function () {
                $host = new DeckTraitHost();
                $card = $host->createCardInLocation('24095', 'Deck-1', 1, 1);
                $moved = $host->moveCard($card->Id, Game::LOCATION_HAND, 1, $card);
                Assert::same(Game::LOCATION_HAND, $moved->Location, 'location');
                Assert::same(Game::LOCATION_HAND, $host->cards->getCard($card->Id)['location'], 'deck');
                Assert::same(0, $host->cards->countCardsInLocation('Deck-1'), 'deck empty');
            },

            'getCardObjectFromDb throws when payload is not a Card' => function () {
                $host = new DeckTraitHost();
                $host->cardRows[42] = [
                    'card_id' => 42,
                    'card_type' => 'x',
                    'card_type_arg' => 0,
                    'card_location' => 'hand',
                    'card_location_arg' => 0,
                    'card_serialized' => serialize('not-a-card'),
                ];
                Assert::throws(
                    fn() => $host->getCardObjectFromDb(42),
                    'could not be unserialized',
                    'bad payload'
                );
            },

            'buildDecks places outfit, fills draw deck, sets ghost rock, shuffles' => function () {
                $host = new DeckTraitHost();
                $deck = $host->findStarterDeckById('SDSloaneGang');
                Assert::true($deck !== null, 'starter exists');
                $host->setPlayerDeckSource(1, $deck);
                $host->seedPlayers([1 => ['player_name' => 'Alice', 'player_color' => 'aa0000']]);
                $host->setPlayerDeckSource(1, $deck);

                $host->buildDecks();

                Assert::same(1, $host->cards->countCardsInLocation('Home-1'), 'outfit at home');
                $expectedDraw = 0;
                foreach ($deck->deck as $entry) {
                    $expectedDraw += (int) $entry->count;
                }
                Assert::same($expectedDraw, $host->cards->countCardsInLocation('Deck-1'), 'draw size');
                Assert::same(1, count($host->deckShuffles), 'shuffled');
                Assert::same('Deck-1', $host->deckShuffles[0], 'shuffle location');
                Assert::same(1, count($host->notifsOfType('deckChosen')), 'deckChosen after all picks');
                Assert::same(1, count($host->notifsOfType('playOutfit')), 'playOutfit notif');
                Assert::true(($host->players[1]['outfit_card_id'] ?? 0) > 0, 'outfit_card_id');
                $outfit = $host->getCardObjectFromDb((int) $host->players[1]['outfit_card_id']);
                Assert::instanceOf(Outfit::class, $outfit, 'outfit type');
                Assert::same($outfit->Wealth, $host->players[1]['player_ghost_rock'], 'ghost rock');
            },

            'buildDecks throws without deck_source' => function () {
                $host = new DeckTraitHost();
                $host->seedPlayers([1 => ['player_name' => 'Alice']]);
                Assert::throws(
                    fn() => $host->buildDecks(),
                    'no valid deck_source',
                    'missing deck'
                );
            },

            'isUnique defaults for Dude/Deed and honors Non-Unique' => function () {
                $harry = new _24073();
                Assert::true($harry->isUnique(), 'dude Unique by default');
                Assert::false($harry->canBeInStartingGang(), 'Harry banned from starting gang');

                $token = new _24261();
                Assert::false($token->isUnique(), 'Non-Unique keyword');
            },
        ];
    }
}
