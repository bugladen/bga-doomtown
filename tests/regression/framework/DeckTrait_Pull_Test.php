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

            'startSkillPull logs needed_pull BEFORE cardPulled (clamped at 0)' => function () {
                $host = new DeckTraitHost();
                $host->seedPlayers([1 => ['player_name' => 'Alice', 'player_color' => 'aa0000']]);
                $deck = $host->getPlayerDeckName(1);
                $pull = $host->createCardInLocation('24155', $deck, 1, 1); // Rank 5
                $madSci = $host->createCardInLocation('24027', $host->getPlayerHomeName(1), 1, 1); // Mad Scientist 1

                $host->notify->messages = [];
                $pulled = $host->startSkillPull(1, $madSci, 'Mad Scientist', 5);
                Assert::same($pull->Id, $pulled->Id, 'pulled top card');

                // The needed_pull message must appear BEFORE cardPulled so Joker pulls see it first.
                $neededIdx = null;
                $pulledIdx = null;
                foreach ($host->notify->messages as $idx => $n) {
                    if ($n['type'] === 'message' && array_key_exists('needed_pull', $n['args'] ?? [])) {
                        $neededIdx = $idx;
                    }
                    if ($n['type'] === 'cardPulled') {
                        $pulledIdx = $idx;
                    }
                }
                Assert::true($neededIdx !== null && $pulledIdx !== null, 'both needed_pull message and cardPulled emitted');
                Assert::true($neededIdx < $pulledIdx, 'needed_pull message logged BEFORE cardPulled');
                Assert::same(4, $host->notify->messages[$neededIdx]['args']['needed_pull'], 'needed_pull = 5 - 1 = 4');
                Assert::same(1, $host->notify->messages[$neededIdx]['args']['rating'], 'skill rating = 1');
                Assert::same(5, $host->notify->messages[$neededIdx]['args']['difficulty'], 'difficulty = 5');
                Assert::true(
                    str_contains((string) $host->notify->messages[$neededIdx]['message'], '${needed_pull}'),
                    'message contains needed_pull placeholder'
                );

                // Skill rating >= difficulty clamps neededPull to 0.
                $clamped = $host->resolveSkillTest($madSci, 'Mad Scientist', 1, 3);
                Assert::same(0, $clamped['neededPull'], 'neededPull clamped at 0');
            },
        ];
    }
}
