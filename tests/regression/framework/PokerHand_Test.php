<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\PokerHand;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\dt2\_24012;
use Bga\Games\doomtown\cards\dt2\_24258;

class PokerHand_Test extends TestCase
{
    public function name(): string
    {
        return 'PokerHand';
    }

    /**
     * @param list<array{0:int,1:string}> $pairs
     * @return list<array{suit: string, rank: int}>
     */
    private function faces(array $pairs): array
    {
        $out = [];
        foreach ($pairs as [$rank, $suit]) {
            $out[] = ['rank' => $rank, 'suit' => $suit];
        }

        return $out;
    }

    public function tests(): array
    {
        return [
            'classifies each hand rank including Dead Man\'s Hand' => function () {
                Assert::same(
                    PokerHand::RANK_HIGH_CARD,
                    PokerHand::fromFaces($this->faces([
                        [1, 'Clubs'], [3, 'Diams'], [7, 'Spades'], [11, 'Clubs'], [13, 'Spades'],
                    ]))->handRank,
                    'high card'
                );
                Assert::same(
                    PokerHand::RANK_PAIR,
                    PokerHand::fromFaces($this->faces([
                        [1, 'Clubs'], [1, 'Diams'], [7, 'Spades'], [11, 'Clubs'], [13, 'Spades'],
                    ]))->handRank,
                    'pair'
                );
                Assert::same(
                    PokerHand::RANK_TWO_PAIR,
                    PokerHand::fromFaces($this->faces([
                        [1, 'Clubs'], [1, 'Diams'], [13, 'Spades'], [13, 'Clubs'], [8, 'Spades'],
                    ]))->handRank,
                    'two pair'
                );
                Assert::same(
                    PokerHand::RANK_THREE_OF_A_KIND,
                    PokerHand::fromFaces($this->faces([
                        [1, 'Clubs'], [1, 'Diams'], [1, 'Spades'], [10, 'Clubs'], [13, 'Spades'],
                    ]))->handRank,
                    'trips'
                );
                Assert::same(
                    PokerHand::RANK_STRAIGHT,
                    PokerHand::fromFaces($this->faces([
                        [1, 'Clubs'], [2, 'Diams'], [3, 'Spades'], [4, 'Diams'], [5, 'Diams'],
                    ]))->handRank,
                    'straight A-5'
                );
                Assert::same(
                    PokerHand::RANK_FLUSH,
                    PokerHand::fromFaces($this->faces([
                        [1, 'Spades'], [5, 'Spades'], [7, 'Spades'], [8, 'Spades'], [10, 'Spades'],
                    ]))->handRank,
                    'flush'
                );
                Assert::same(
                    PokerHand::RANK_FULL_HOUSE,
                    PokerHand::fromFaces($this->faces([
                        [1, 'Clubs'], [1, 'Diams'], [1, 'Spades'], [13, 'Clubs'], [13, 'Spades'],
                    ]))->handRank,
                    'full house'
                );
                Assert::same(
                    PokerHand::RANK_FOUR_OF_A_KIND,
                    PokerHand::fromFaces($this->faces([
                        [1, 'Clubs'], [1, 'Spades'], [1, 'Hearts'], [1, 'Diams'], [7, 'Hearts'],
                    ]))->handRank,
                    'quads'
                );
                Assert::same(
                    PokerHand::RANK_STRAIGHT_FLUSH,
                    PokerHand::fromFaces($this->faces([
                        [1, 'Diams'], [2, 'Diams'], [3, 'Diams'], [4, 'Diams'], [5, 'Diams'],
                    ]))->handRank,
                    'straight flush'
                );
                Assert::same(
                    PokerHand::RANK_FIVE_OF_A_KIND,
                    PokerHand::fromFaces($this->faces([
                        [1, 'Clubs'], [1, 'Clubs'], [1, 'Diams'], [1, 'Spades'], [1, 'Hearts'],
                    ]))->handRank,
                    'five'
                );
                Assert::same(
                    PokerHand::RANK_DEAD_MANS_HAND,
                    PokerHand::fromFaces($this->faces([
                        [1, 'Clubs'], [1, 'Spades'], [8, 'Clubs'], [8, 'Spades'], [11, 'Diams'],
                    ]))->handRank,
                    'DMH'
                );
            },

            'aces are low — A-K-Q-J-10 is not a straight' => function () {
                $hand = PokerHand::fromFaces($this->faces([
                    [1, 'Clubs'], [13, 'Diams'], [12, 'Spades'], [11, 'Diams'], [10, 'Hearts'],
                ]));
                Assert::same(PokerHand::RANK_HIGH_CARD, $hand->handRank, 'broadway not straight');
            },

            'comparison example 1: trips sixes break on kickers' => function () {
                $a = PokerHand::fromFaces($this->faces([
                    [6, 'Diams'], [6, 'Clubs'], [6, 'Spades'], [9, 'Spades'], [10, 'Diams'],
                ]));
                $b = PokerHand::fromFaces($this->faces([
                    [6, 'Hearts'], [6, 'Clubs'], [6, 'Diams'], [4, 'Spades'], [8, 'Diams'],
                ]));
                Assert::same(PokerHand::RANK_THREE_OF_A_KIND, $a->handRank, 'a rank');
                Assert::true($a->compareTo($b) > 0, 'A beats B (10 > 8)');
            },

            'comparison example 2: full house breaks on the pair' => function () {
                $a = PokerHand::fromFaces($this->faces([
                    [7, 'Diams'], [7, 'Clubs'], [7, 'Spades'], [9, 'Spades'], [9, 'Diams'],
                ]));
                $b = PokerHand::fromFaces($this->faces([
                    [7, 'Hearts'], [7, 'Clubs'], [7, 'Diams'], [8, 'Spades'], [8, 'Diams'],
                ]));
                Assert::true($a->compareTo($b) > 0, 'nines beat eights');
            },

            'comparison example 3: flush breaks on highest card' => function () {
                $a = PokerHand::fromFaces($this->faces([
                    [2, 'Clubs'], [4, 'Clubs'], [7, 'Clubs'], [10, 'Clubs'], [11, 'Clubs'],
                ]));
                $b = PokerHand::fromFaces($this->faces([
                    [6, 'Diams'], [8, 'Diams'], [10, 'Diams'], [11, 'Diams'], [13, 'Diams'],
                ]));
                Assert::true($b->compareTo($a) > 0, 'K flush beats J flush');
            },

            'two pair compares high pair then low pair then kicker' => function () {
                $a = PokerHand::fromFaces($this->faces([
                    [13, 'Clubs'], [13, 'Diams'], [8, 'Spades'], [8, 'Clubs'], [2, 'Spades'],
                ]));
                $b = PokerHand::fromFaces($this->faces([
                    [12, 'Clubs'], [12, 'Diams'], [11, 'Spades'], [11, 'Clubs'], [10, 'Spades'],
                ]));
                Assert::true($a->compareTo($b) > 0, 'Kings over eights beat queens over jacks');
            },

            'identical hands compare equal' => function () {
                $a = PokerHand::fromFaces($this->faces([
                    [2, 'Spades'], [3, 'Diams'], [4, 'Diams'], [5, 'Clubs'], [7, 'Clubs'],
                ]));
                $b = PokerHand::fromFaces($this->faces([
                    [2, 'Hearts'], [3, 'Clubs'], [4, 'Spades'], [5, 'Diams'], [7, 'Hearts'],
                ]));
                // Same ranks / kickers (suits ignored for identity in tiebreakers).
                Assert::true($a->isIdenticalTo($b), 'identical high cards');
            },

            'formatCards uses face labels and suit glyphs' => function () {
                $hand = PokerHand::fromFaces($this->faces([
                    [1, 'Clubs'], [3, 'Diams'], [7, 'Spades'], [11, 'Clubs'], [13, 'Spades'],
                ]));
                Assert::same('A♣ 3♦ 7♠ J♣ K♠', $hand->formatCards(), 'format');
                Assert::same('High Card', $hand->rankLabel(), 'label');
            },

            'legal four of a kind is not cheatin\'' => function () {
                $hand = PokerHand::fromFaces($this->faces([
                    [6, 'Clubs'], [6, 'Spades'], [6, 'Hearts'], [6, 'Diams'], [12, 'Hearts'],
                ]));
                Assert::same(PokerHand::RANK_FOUR_OF_A_KIND, $hand->handRank, 'rank');
                Assert::false($hand->isCheatin(), 'legal quads');
            },

            'duplicate suit and value is cheatin\'' => function () {
                // Two 6♣ — needs a second deck (DT2e cheatin' example).
                $hand = PokerHand::fromFaces($this->faces([
                    [6, 'Clubs'], [6, 'Clubs'], [6, 'Hearts'], [6, 'Diams'], [12, 'Hearts'],
                ]));
                Assert::same(PokerHand::RANK_FOUR_OF_A_KIND, $hand->handRank, 'rank');
                Assert::true($hand->isCheatin(), 'duplicate 6♣');
            },

            'joker making five of a kind is not cheatin\'' => function () {
                $cards = [];
                foreach ([['Clubs', 1], ['Spades', 1], ['Hearts', 1], ['Diams', 1]] as [$suit, $rank]) {
                    $card = new _24012();
                    $card->Suit = $suit;
                    $card->Rank = $rank;
                    $cards[] = $card;
                }
                $cards[] = new _24258();
                $hand = PokerHand::fromCards($cards, false);
                Assert::same(PokerHand::RANK_FIVE_OF_A_KIND, $hand->handRank, 'five via joker');
                Assert::false($hand->isCheatin(), 'joker does not create cheatin\'');
            },

            'cheatin\' four of a kind stays cheatin\' with a joker' => function () {
                $cards = [];
                foreach ([['Clubs', 6], ['Clubs', 6], ['Hearts', 6], ['Diams', 6]] as [$suit, $rank]) {
                    $card = new _24012();
                    $card->Suit = $suit;
                    $card->Rank = $rank;
                    $cards[] = $card;
                }
                $cards[] = new _24258();
                $hand = PokerHand::fromCards($cards, false);
                Assert::true($hand->isCheatin(), 'still cheatin\' with joker');
            },

            'withHandRankDelta raises rank and marks modified' => function () {
                $hand = PokerHand::fromFaces($this->faces([
                    [6, 'Clubs'], [6, 'Spades'], [2, 'Hearts'], [3, 'Diams'], [4, 'Clubs'],
                ]));
                Assert::same(PokerHand::RANK_PAIR, $hand->handRank, 'base');
                $raised = $hand->withHandRankDelta(1);
                Assert::same(PokerHand::RANK_TWO_PAIR, $raised->handRank, 'raised');
                Assert::true($raised->isRankModified, 'modified');
                Assert::false($hand->isRankModified, 'original untouched');
            },

            'withCheatin forces illegal flag without changing rank' => function () {
                $hand = PokerHand::fromFaces($this->faces([
                    [6, 'Clubs'], [6, 'Spades'], [2, 'Hearts'], [3, 'Diams'], [4, 'Clubs'],
                ]));
                Assert::false($hand->isCheatin(), 'legal');
                $forced = $hand->withCheatin(true);
                Assert::true($forced->isCheatin(), 'forced');
                Assert::same($hand->handRank, $forced->handRank, 'rank unchanged');
                Assert::same($hand, $hand->withCheatin(false), 'same when already false');
            },

            'modified hand loses to unmodified same rank' => function () {
                $pair = PokerHand::fromFaces($this->faces([
                    [6, 'Clubs'], [6, 'Spades'], [2, 'Hearts'], [3, 'Diams'], [4, 'Clubs'],
                ]));
                $raisedHighCard = PokerHand::fromFaces($this->faces([
                    [1, 'Clubs'], [3, 'Spades'], [5, 'Hearts'], [7, 'Diams'], [9, 'Clubs'],
                ]))->withHandRankDelta(1);
                Assert::same(PokerHand::RANK_PAIR, $raisedHighCard->handRank, 'mod to pair');
                Assert::true($pair->compareTo($raisedHighCard) > 0, 'unmodified beats modified');
            },

            'two hands modified to the same rank tie' => function () {
                $a = PokerHand::fromFaces($this->faces([
                    [1, 'Clubs'], [3, 'Spades'], [5, 'Hearts'], [7, 'Diams'], [9, 'Clubs'],
                ]))->withHandRankDelta(1);
                $b = PokerHand::fromFaces($this->faces([
                    [2, 'Clubs'], [4, 'Spades'], [6, 'Hearts'], [8, 'Diams'], [10, 'Clubs'],
                ]))->withHandRankDelta(1);
                Assert::same(0, $a->compareTo($b), 'both modified → tie');
            },

            'hand rank delta clamps at 11' => function () {
                $dmh = PokerHand::fromFaces($this->faces([
                    [1, 'Clubs'], [1, 'Spades'], [8, 'Clubs'], [8, 'Spades'], [11, 'Diams'],
                ]));
                // Dead Man's Hand is 11 when it matches — if this face set isn't DMH,
                // still clamp whatever max we get +1.
                $raised = $dmh->withHandRankDelta(20);
                Assert::same(11, $raised->handRank, 'max 11');
            },

            'getTiebreakerDetail explains ranking cards, kickers, and modified rank' => function () {
                // Full house: tied trips (7s), pair decides (9 vs 8)
                $fhA = PokerHand::fromFaces($this->faces([
                    [7, 'Clubs'], [7, 'Spades'], [7, 'Hearts'], [9, 'Diams'], [9, 'Clubs'],
                ]));
                $fhB = PokerHand::fromFaces($this->faces([
                    [7, 'Diams'], [7, 'Clubs'], [7, 'Spades'], [8, 'Hearts'], [8, 'Diams'],
                ]));
                $tbFh = $fhA->getTiebreakerDetail($fhB);
                Assert::same('card', $tbFh['type'], 'full house card tiebreaker');
                Assert::same('pair', $tbFh['label'], 'full house pair label');
                Assert::same('9', $tbFh['selfValue'], 'winner pair 9');
                Assert::same('8', $tbFh['otherValue'], 'loser pair 8');

                // Three of a kind: tied trips (6s), kicker decides (10 vs 8)
                $tripsA = PokerHand::fromFaces($this->faces([
                    [6, 'Clubs'], [6, 'Spades'], [6, 'Hearts'], [10, 'Diams'], [9, 'Clubs'],
                ]));
                $tripsB = PokerHand::fromFaces($this->faces([
                    [6, 'Diams'], [6, 'Clubs'], [6, 'Spades'], [8, 'Hearts'], [4, 'Diams'],
                ]));
                $tbTrips = $tripsA->getTiebreakerDetail($tripsB);
                Assert::same('kicker', $tbTrips['label'], 'trips kicker label');
                Assert::same('10', $tbTrips['selfValue'], 'winner kicker 10');
                Assert::same('8', $tbTrips['otherValue'], 'loser kicker 8');

                // Modified vs unmodified same rank
                $pair = PokerHand::fromFaces($this->faces([
                    [6, 'Clubs'], [6, 'Spades'], [2, 'Hearts'], [3, 'Diams'], [4, 'Clubs'],
                ]));
                $modPair = PokerHand::fromFaces($this->faces([
                    [1, 'Clubs'], [3, 'Spades'], [5, 'Hearts'], [7, 'Diams'], [9, 'Clubs'],
                ]))->withHandRankDelta(1);
                $tbMod = $pair->getTiebreakerDetail($modPair);
                Assert::same('modified', $tbMod['type'], 'modified tiebreaker');

                // Identical hands → null
                Assert::same(null, $pair->getTiebreakerDetail($pair), 'identical returns null');
                // Different ranks → null
                Assert::same(null, $fhA->getTiebreakerDetail($pair), 'different rank returns null');
            },
        ];
    }
}
