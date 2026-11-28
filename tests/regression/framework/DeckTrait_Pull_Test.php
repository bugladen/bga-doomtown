<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\PokerHand;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\DeckTraitHost;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Joker;

/**
 * DeckTrait::pullTopCardFromPlayerDeck / finishPull.
 */
class DeckTrait_Pull_Test extends TestCase
{
    public function name(): string
    {
        return 'DeckTrait: pull';
    }

    public function tests(): array
    {
        return [
            'pull announces card face (value + suit) with inject code' => function () {
                $host = new DeckTraitHost();
                $host->seedPlayers([1 => ['player_name' => 'Alice', 'player_color' => 'aa0000']]);
                $deck = $host->getPlayerDeckName(1);
                $card = $host->createCardInLocation('24095', $deck, 1, 1);
                // Mahogany Jackson: Spades 5
                Assert::same('Spades', $card->Suit, 'suit');
                Assert::same(5, $card->Rank, 'rank');

                $host->notify->messages = [];
                $pulled = $host->pullTopCardFromPlayerDeck(1);

                Assert::same($card->Id, $pulled->Id, 'pulled top');
                $notifs = $host->notifsOfType('cardPulled');
                Assert::count(1, $notifs, 'one cardPulled');
                $args = $notifs[0]['args'];
                Assert::same($card->getInjectCode(), $args['card_inject_code'] ?? null, 'inject');
                Assert::same(
                    PokerHand::formatFace(5, 'Spades'),
                    $args['card_face'] ?? null,
                    'face'
                );
                Assert::same('5♠', $args['card_face'], 'glyph');
                Assert::true(
                    str_contains((string) $notifs[0]['message'], '${card_face}'),
                    'log includes face placeholder'
                );
                Assert::true(
                    str_contains((string) $notifs[0]['message'], '${card_inject_code}'),
                    'log includes inject placeholder'
                );
            },

            'joker pull omits face until chosen' => function () {
                $host = new DeckTraitHost();
                $host->seedPlayers([1 => ['player_name' => 'Alice', 'player_color' => 'aa0000']]);
                $deck = $host->getPlayerDeckName(1);
                $joker = $host->createCardInLocation('24258', $deck, 1, 1);
                Assert::instanceOf(Joker::class, $joker, 'joker');
                Assert::same(null, $joker->Suit, 'no suit');
                Assert::same(null, $joker->Rank, 'no rank');

                $host->notify->messages = [];
                $host->pullTopCardFromPlayerDeck(1);

                $notifs = $host->notifsOfType('cardPulled');
                Assert::count(1, $notifs, 'one cardPulled');
                Assert::false(isset($notifs[0]['args']['card_face']), 'no face arg');
                Assert::false(
                    str_contains((string) $notifs[0]['message'], '${card_face}'),
                    'log has no face placeholder'
                );
            },

            'finishPull discards a normal pull' => function () {
                $host = new DeckTraitHost();
                $host->seedPlayers([1 => ['player_name' => 'Alice', 'player_color' => 'aa0000']]);
                $deck = $host->getPlayerDeckName(1);
                $card = $host->createCardInLocation('24095', $deck, 1, 1);
                $pulled = $host->pullTopCardFromPlayerDeck(1);

                $host->notify->messages = [];
                $host->finishPull(1, $pulled);

                Assert::same(
                    $host->getPlayerDiscardName(1),
                    $host->cards->getCard($card->Id)['location'],
                    'discarded'
                );
                Assert::count(1, $host->notifsOfType('cardDiscardedFromDeck'), 'discard notif');
            },

            'finishPull aces a joker to Boot Hill' => function () {
                $host = new DeckTraitHost();
                $host->seedPlayers([1 => ['player_name' => 'Alice', 'player_color' => 'aa0000']]);
                $deck = $host->getPlayerDeckName(1);
                $joker = $host->createCardInLocation('24258', $deck, 1, 1);
                $pulled = $host->pullTopCardFromPlayerDeck(1);

                $host->notify->messages = [];
                $host->finishPull(1, $pulled);

                Assert::same(
                    $host->getPlayerBootHillName(1),
                    $host->cards->getCard($joker->Id)['location'],
                    'aced'
                );
                Assert::count(1, $host->notifsOfType('cardAced'), 'ace notif');
            },
        ];
    }
}
