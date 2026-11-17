<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\DeckTraitHost;
use Bga\Games\doomtown\Tests\Harness\TestCase;

/**
 * DeckTrait::playerDrawCard / shufflePlayerDiscardIntoPlayerDeck / drawPlayHand.
 */
class DeckTrait_Draw_Test extends TestCase
{
    public function name(): string
    {
        return 'DeckTrait: draw';
    }

    public function tests(): array
    {
        return [
            'draw takes the top of the deck into Hand-{id}' => function () {
                $host = new DeckTraitHost();
                $deck = $host->getPlayerDeckName(1);
                $hand = $host->getPlayerHandName(1);
                $bottom = $host->createCardInLocation('24095', $deck, 1, 1);
                $top = $host->createCardInLocation('24096', $deck, 1, 1);

                $drawn = $host->playerDrawCard(1);

                Assert::same($top->Id, $drawn->Id, 'drew top');
                Assert::same($hand, $drawn->Location, 'Location Hand-1');
                Assert::same($hand, $host->cards->getCard($drawn->Id)['location'], 'deck row');
                Assert::same($deck, $host->cards->getCard($bottom->Id)['location'], 'bottom stays');
            },

            'empty deck reshuffles discard before drawing' => function () {
                $host = new DeckTraitHost();
                $discard = $host->getPlayerDiscardName(1);
                $card = $host->createCardInLocation('24095', $discard, 1, 1);

                $host->notify->messages = [];
                $drawn = $host->playerDrawCard(1);

                Assert::same($card->Id, $drawn->Id, 'drew recycled');
                Assert::same($host->getPlayerHandName(1), $drawn->Location, 'in hand');
                $shuffleNotifs = $host->notifsOfType('playerDiscardShuffled');
                Assert::count(1, $shuffleNotifs, 'shuffle announce');
                Assert::same([], $shuffleNotifs[0]['args']['discard'] ?? null, 'discard cleared in notif');
                Assert::same(0, $host->cards->countCardsInLocation($discard), 'discard empty');
            },

            'reshuffle throws when deck and discard are empty' => function () {
                $host = new DeckTraitHost();
                Assert::throws(
                    fn() => $host->playerDrawCard(1),
                    'empty deck and discard',
                    'cannot draw'
                );
            },

            'drawPlayHand shuffles then draws five' => function () {
                $host = new DeckTraitHost();
                $deck = $host->getPlayerDeckName(1);
                for ($i = 0; $i < 8; $i++) {
                    $host->createCardInLocation('24095', $deck, 1, 1);
                }
                $host->deckShuffles = [];

                $drawn = $host->drawPlayHand(1, 5);

                Assert::same(5, count($drawn), 'five cards');
                Assert::same(5, $host->cards->countCardsInLocation($host->getPlayerHandName(1)), 'hand size');
                Assert::same(3, $host->cards->countCardsInLocation($deck), 'deck remainder');
                Assert::true(count($host->deckShuffles) >= 1, 'shuffled before draw');
            },

            'drawPlayHand can finish from discard when deck runs out mid-draw' => function () {
                $host = new DeckTraitHost();
                $deck = $host->getPlayerDeckName(1);
                $discard = $host->getPlayerDiscardName(1);
                $host->createCardInLocation('24095', $deck, 1, 1);
                $host->createCardInLocation('24096', $deck, 1, 1);
                for ($i = 0; $i < 3; $i++) {
                    $host->createCardInLocation('24097', $discard, 1, 1);
                }

                $drawn = $host->drawPlayHand(1, 5);

                Assert::same(5, count($drawn), 'five via reshuffle');
                Assert::same(0, $host->cards->countCardsInLocation($discard), 'discard consumed');
                Assert::count(1, $host->notifsOfType('playerDiscardShuffled'), 'reshuffled once');
            },

            'drawGamblingHand draws into GamblingHand without touching play hand' => function () {
                $host = new DeckTraitHost();
                $deck = $host->getPlayerDeckName(1);
                $hand = $host->getPlayerHandName(1);
                $gambling = $host->getPlayerGamblingHandName(1);
                for ($i = 0; $i < 8; $i++) {
                    $host->createCardInLocation('24095', $deck, 1, 1);
                }
                $play = $host->playerDrawCard(1);
                $host->deckShuffles = [];

                $drawn = $host->drawGamblingHand(1, 5);

                Assert::same(5, count($drawn), 'five cards');
                Assert::same(1, $host->cards->countCardsInLocation($hand), 'play hand kept');
                Assert::same($hand, $host->cards->getCard($play->Id)['location'], 'play card stays');
                Assert::same(5, $host->cards->countCardsInLocation($gambling), 'gambling size');
                Assert::same($gambling, $drawn[0]->Location, 'Location GamblingHand-1');
                Assert::same(0, count($host->deckShuffles), 'no full-deck reshuffle');
            },
        ];
    }
}
