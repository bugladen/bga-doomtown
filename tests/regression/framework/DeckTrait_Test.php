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

            // WHY: Used is persisted with the card; a discarded / aced card must be fresh
            // if it is ever reshuffled and redrawn (or a dude is brought back).
            'moveCard to Discard clears Used abilities and persists it' => function () {
                $host = new DeckTraitHost();
                $card = $host->createCardInLocation('24216', Game::LOCATION_HAND, 1, 1);
                $action = $card->getActions()[0];
                $action->Used = true;
                $host->updateCardObjectInDb($card);
                Assert::true($host->getCardObjectFromDb($card->Id)->getActions()[0]->Used, 'seeded Used');

                $host->moveCard($card->Id, $host->getPlayerDiscardName(1), 1, $card);

                Assert::false($action->Used, 'in-memory cleared');
                Assert::false($host->getCardObjectFromDb($card->Id)->getActions()[0]->Used, 'persisted cleared');
            },

            'moveCard to BootHill clears Used abilities' => function () {
                $host = new DeckTraitHost();
                $card = $host->createCardInLocation('24216', Game::LOCATION_HAND, 1, 1);
                $card->getActions()[0]->Used = true;
                $host->updateCardObjectInDb($card);

                $host->moveCard($card->Id, $host->getPlayerBootHillName(1), 1, $card);

                Assert::false($host->getCardObjectFromDb($card->Id)->getActions()[0]->Used, 'cleared');
            },

            'moveCard to a non-discard location keeps Used' => function () {
                $host = new DeckTraitHost();
                $card = $host->createCardInLocation('24216', 'Deck-1', 1, 1);
                $card->getActions()[0]->Used = true;
                $host->updateCardObjectInDb($card);

                $host->moveCard($card->Id, Game::LOCATION_HAND, 1, $card);

                Assert::true($host->getCardObjectFromDb($card->Id)->getActions()[0]->Used, 'kept');
            },

            'clearUsedAbilities clears Actions and Reacts and reports the count' => function () {
                $host = new DeckTraitHost();
                $dave = $host->createCardInLocation('24086', Game::LOCATION_TOWN_SQUARE, 1, 1);
                foreach ($dave->getReacts() as $react) {
                    $react->Used = true;
                }
                $expected = count($dave->getReacts());
                Assert::true($expected > 0, 'Dave has a React');

                Assert::same($expected, $host->clearUsedAbilities($dave), 'count');
                foreach ($dave->getReacts() as $react) {
                    Assert::false($react->Used, 'react cleared');
                }
                Assert::same(0, $host->clearUsedAbilities($dave), 'idempotent');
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
                Assert::same($outfit->Wealth, $host->players[1]['player_stash'], 'stash');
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

            'getPayableUpkeepForDude adds influence for other-faction Dudes' => function () {
                $host = new DeckTraitHost();
                $host->seedPlayers([1 => ['player_name' => 'Alice', 'player_color' => 'aa0000']]);
                $host->setPlayerDeckSource(1, $host->findStarterDeckById('SDSloaneGang'));
                $host->buildDecks();

                // Law Dogs dude under Outlaws outfit → +ModifiedInfluence.
                $other = $host->createCardInLocation('24070', 'Home-1', 1, 1);
                $other->ModifiedUpkeep = 1;
                $other->ModifiedInfluence = 2;
                $host->updateCardObjectInDb($other);

                Assert::same(3, $host->getPayableUpkeepForDude($other, 1), 'base + influence');
                Assert::same(2, $host->getOtherFactionUpkeepSurcharge($other, 1), 'surcharge');

                // Same faction (Outlaws) — no surcharge.
                $same = $host->createCardInLocation('24085', 'Home-1', 1, 1);
                $same->ModifiedUpkeep = 1;
                $same->ModifiedInfluence = 3;
                $host->updateCardObjectInDb($same);
                Assert::same(1, $host->getPayableUpkeepForDude($same, 1), 'same faction');
                Assert::same(0, $host->getOtherFactionUpkeepSurcharge($same, 1), 'no surcharge');

                // Drifter — no surcharge.
                $drifter = $host->createCardInLocation('24093', 'Home-1', 1, 1);
                $drifter->ModifiedUpkeep = 1;
                $drifter->ModifiedInfluence = 4;
                $host->updateCardObjectInDb($drifter);
                Assert::same(1, $host->getPayableUpkeepForDude($drifter, 1), 'drifter');
                Assert::same(0, $host->getOtherFactionUpkeepSurcharge($drifter, 1), 'drifter no surcharge');
            },

            'addCardCondition and removeCardCondition persist and notify cardConditionAdded/Removed' => function () {
                $host = new DeckTraitHost();
                $card = $host->createCardInLocation('24085', 'Home-1', 1, 1);

                // First condition added → persisted + notified.
                Assert::true(
                    $host->addCardCondition($card, Game::SLOANE_GANG_CONDITION),
                    'first add returns true'
                );
                // Duplicate add is idempotent and sends no extra notification.
                Assert::false(
                    $host->addCardCondition($card, Game::SLOANE_GANG_CONDITION),
                    'duplicate add returns false'
                );

                // Second condition stacks on the same card.
                Assert::true(
                    $host->addCardCondition($card, Game::HIDING_IN_THE_SHADOWS_CONDITION),
                    'second add returns true'
                );

                $added = $host->notifsOfType('cardConditionAdded');
                Assert::count(2, $added, 'two cardConditionAdded notifs');
                Assert::same($card->Id, $added[0]['args']['cardId'], 'first cardId');
                Assert::same(Game::SLOANE_GANG_CONDITION, $added[0]['args']['condition'], 'first condition');
                Assert::same([Game::SLOANE_GANG_CONDITION], $added[0]['args']['conditions'], 'first conditions list');
                Assert::same(
                    [Game::SLOANE_GANG_CONDITION, Game::HIDING_IN_THE_SHADOWS_CONDITION],
                    $added[1]['args']['conditions'],
                    'second conditions list includes both'
                );

                $fromDb = $host->getCardObjectFromDb($card->Id);
                Assert::same(
                    [Game::SLOANE_GANG_CONDITION, Game::HIDING_IN_THE_SHADOWS_CONDITION],
                    $fromDb->Conditions,
                    'persisted to DB'
                );

                // Removing one leaves the other intact in notification payload.
                Assert::true(
                    $host->removeCardCondition($card, Game::SLOANE_GANG_CONDITION),
                    'first remove returns true'
                );
                Assert::false(
                    $host->removeCardCondition($card, Game::SLOANE_GANG_CONDITION),
                    'duplicate remove returns false'
                );
                Assert::true(
                    $host->removeCardCondition($card, Game::HIDING_IN_THE_SHADOWS_CONDITION),
                    'second remove returns true'
                );

                $removed = $host->notifsOfType('cardConditionRemoved');
                Assert::count(2, $removed, 'two cardConditionRemoved notifs');
                Assert::same(
                    [Game::HIDING_IN_THE_SHADOWS_CONDITION],
                    $removed[0]['args']['conditions'],
                    'remaining condition after first removal'
                );
                Assert::same([], $removed[1]['args']['conditions'], 'empty after last removal');

                $afterDb = $host->getCardObjectFromDb($card->Id);
                Assert::same([], $afterDb->Conditions, 'cleared in DB');
            },
        ];
    }
}
