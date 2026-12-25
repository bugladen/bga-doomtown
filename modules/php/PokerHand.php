<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * Evaluate and compare Doomtown draw hands (DT2e Poker Hand Ranks + Tied Hand Ranks).
 * Aces are always low (1). Jokers are wild; for Lowball they are assigned to minimize strength.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown;

use Bga\GameFramework\SystemException;
use Bga\Games\doomtown\cards\Card;
use Bga\Games\doomtown\cards\Joker;

final class PokerHand
{
    public const RANK_HIGH_CARD = 1;
    public const RANK_PAIR = 2;
    public const RANK_TWO_PAIR = 3;
    public const RANK_THREE_OF_A_KIND = 4;
    public const RANK_STRAIGHT = 5;
    public const RANK_FLUSH = 6;
    public const RANK_FULL_HOUSE = 7;
    public const RANK_FOUR_OF_A_KIND = 8;
    public const RANK_STRAIGHT_FLUSH = 9;
    public const RANK_FIVE_OF_A_KIND = 10;
    public const RANK_DEAD_MANS_HAND = 11;

    public const SUIT_SPADES = 'Spades';
    public const SUIT_HEARTS = 'Hearts';
    public const SUIT_CLUBS = 'Clubs';
    public const SUIT_DIAMS = 'Diams';

    /** @var list<string> */
    private const SUITS = [
        self::SUIT_SPADES,
        self::SUIT_HEARTS,
        self::SUIT_CLUBS,
        self::SUIT_DIAMS,
    ];

    public int $handRank;

    /** @var list<int> Comparison key high→low per DT2e Tied Hand Ranks table */
    public array $tiebreakers;

    /**
     * Resolved faces used for evaluation / announcement.
     *
     * @var list<array{suit: string, rank: int}>
     */
    public array $faces;

    /**
     * DT2e: illegal / cheatin' if the hand needs duplicate suit+value cards
     * from a second deck. Jokers are wild and never create cheatin' by themselves.
     */
    public bool $isCheatin;

    /**
     * True when a card effect raised/lowered handRank (DT2e: worst of that rank).
     */
    public bool $isRankModified;

    /**
     * @param list<array{suit: string, rank: int}> $faces
     * @param list<int> $tiebreakers
     */
    private function __construct(
        int $handRank,
        array $tiebreakers,
        array $faces,
        bool $isCheatin = false,
        bool $isRankModified = false
    ) {
        $this->handRank = $handRank;
        $this->tiebreakers = $tiebreakers;
        $this->faces = $faces;
        $this->isCheatin = $isCheatin;
        $this->isRankModified = $isRankModified;
    }

    /**
     * Apply a Resolution / card hand-rank delta (clamped to 1–11). Always marks
     * the hand modified so compare treats it as the worst of that rank.
     */
    public function withHandRankDelta(int $delta): self
    {
        $rank = $this->handRank + $delta;
        if ($rank < 1) {
            $rank = 1;
        } elseif ($rank > 11) {
            $rank = 11;
        }

        return new self($rank, $this->tiebreakers, $this->faces, $this->isCheatin, true);
    }

    /**
     * Studio / debug: treat this hand as cheatin' (or not) without changing cards.
     * WHY: Natural duplicate suit+value is rare from a single shuffled deck —
     * Baker-style Resolutions need a reliable Studio trigger.
     */
    public function withCheatin(bool $isCheatin = true): self
    {
        if ($this->isCheatin === $isCheatin) {
            return $this;
        }

        return new self(
            $this->handRank,
            $this->tiebreakers,
            $this->faces,
            $isCheatin,
            $this->isRankModified
        );
    }

    /**
     * Evaluate five concrete faces (already resolved suits/ranks).
     *
     * @param list<array{suit: string, rank: int}> $faces
     */
    public static function fromFaces(array $faces): self
    {
        if (count($faces) !== 5) {
            throw new SystemException('PokerHand requires exactly five cards');
        }

        $normalized = [];
        foreach ($faces as $face) {
            $normalized[] = [
                'suit' => self::normalizeSuit((string) $face['suit']),
                'rank' => self::normalizeRank((int) $face['rank']),
            ];
        }

        return self::evaluateNormalized(
            $normalized,
            self::hasDuplicateSuitAndValue($normalized)
        );
    }

    /**
     * Evaluate cards from a draw / gambling hand. Unassigned jokers are wild:
     * for Lowball they are assigned to produce the lowest possible strength.
     * Cheatin' is based only on non-joker cards (DT2e: a joker never makes a
     * hand cheatin'; a cheatin' four-of-a-kind stays cheatin' with a joker).
     *
     * @param list<Card> $cards
     */
    public static function fromCards(array $cards, bool $minimizeForLowball = true): self
    {
        if (count($cards) !== 5) {
            throw new SystemException('PokerHand requires exactly five cards');
        }

        $fixed = [];
        $jokerCount = 0;
        foreach ($cards as $card) {
            if ($card instanceof Joker || $card->Suit === null || $card->Rank === null) {
                $jokerCount++;
                continue;
            }
            $fixed[] = [
                'suit' => self::normalizeSuit((string) $card->Suit),
                'rank' => self::normalizeRank((int) $card->Rank),
            ];
        }

        $isCheatin = self::hasDuplicateSuitAndValue($fixed);

        if ($jokerCount === 0) {
            return self::evaluateNormalized($fixed, $isCheatin);
        }

        return self::assignJokers($fixed, $jokerCount, $minimizeForLowball, $isCheatin);
    }

    /** DT2e: true when the hand could not be made from a single 52-card deck. */
    public function isCheatin(): bool
    {
        return $this->isCheatin;
    }

    /**
     * Two cards with the same suit and value cannot exist in one deck.
     *
     * @param list<array{suit: string, rank: int}> $faces
     */
    public static function hasDuplicateSuitAndValue(array $faces): bool
    {
        $seen = [];
        foreach ($faces as $face) {
            $key = $face['suit'] . ':' . $face['rank'];
            if (isset($seen[$key])) {
                return true;
            }
            $seen[$key] = true;
        }

        return false;
    }

    /**
     * Positive if $this is a higher (stronger) poker hand than $other.
     * Zero if identical after all Tied Hand Ranks comparisons.
     *
     * DT2e modifying hand ranks: a modified hand is the worst of that rank
     * (loses to any unmodified hand of the same rank). Two hands modified to
     * the same rank tie (no tiebreakers).
     */
    public function compareTo(self $other): int
    {
        if ($this->handRank !== $other->handRank) {
            return $this->handRank <=> $other->handRank;
        }

        if ($this->isRankModified !== $other->isRankModified) {
            return $this->isRankModified ? -1 : 1;
        }
        if ($this->isRankModified && $other->isRankModified) {
            return 0;
        }

        $len = max(count($this->tiebreakers), count($other->tiebreakers));
        for ($i = 0; $i < $len; $i++) {
            $a = $this->tiebreakers[$i] ?? 0;
            $b = $other->tiebreakers[$i] ?? 0;
            if ($a !== $b) {
                return $a <=> $b;
            }
        }

        return 0;
    }

    public function isIdenticalTo(self $other): bool
    {
        return $this->compareTo($other) === 0;
    }

    /**
     * Explain what broke a same-rank tie between $this and $other.
     *
     * Returns null when hand ranks differ or the two hands are completely tied.
     *
     * @return ?array{type: 'modified'|'card', label: string, selfValue: string, otherValue: string}
     */
    public function getTiebreakerDetail(self $other): ?array
    {
        if ($this->handRank !== $other->handRank) {
            return null;
        }

        if ($this->isRankModified !== $other->isRankModified) {
            return [
                'type' => 'modified',
                'label' => '',
                'selfValue' => '',
                'otherValue' => '',
            ];
        }
        if ($this->isRankModified && $other->isRankModified) {
            return null;
        }

        $len = max(count($this->tiebreakers), count($other->tiebreakers));
        for ($i = 0; $i < $len; $i++) {
            $a = $this->tiebreakers[$i] ?? 0;
            $b = $other->tiebreakers[$i] ?? 0;
            if ($a !== $b) {
                return [
                    'type' => 'card',
                    'label' => self::tiebreakerSlotLabel($this->handRank, $i),
                    'selfValue' => self::formatRank($a),
                    'otherValue' => self::formatRank($b),
                ];
            }
        }

        return null;
    }

    private static function tiebreakerSlotLabel(int $handRank, int $index): string
    {
        return match ($handRank) {
            self::RANK_FIVE_OF_A_KIND => clienttranslate('five of a kind'),
            self::RANK_STRAIGHT_FLUSH, self::RANK_STRAIGHT => clienttranslate('high card'),
            self::RANK_FOUR_OF_A_KIND => $index === 0
                ? clienttranslate('four of a kind')
                : clienttranslate('kicker'),
            self::RANK_FULL_HOUSE => $index === 0
                ? clienttranslate('three of a kind')
                : clienttranslate('pair'),
            self::RANK_FLUSH, self::RANK_HIGH_CARD => $index === 0
                ? clienttranslate('high card')
                : clienttranslate('next highest card'),
            self::RANK_THREE_OF_A_KIND => $index === 0
                ? clienttranslate('three of a kind')
                : clienttranslate('kicker'),
            self::RANK_TWO_PAIR => match ($index) {
                0 => clienttranslate('high pair'),
                1 => clienttranslate('low pair'),
                default => clienttranslate('kicker'),
            },
            self::RANK_PAIR => $index === 0
                ? clienttranslate('pair')
                : clienttranslate('kicker'),
            default => clienttranslate('high card'),
        };
    }

    public static function formatRank(int $rank): string
    {
        return match (self::normalizeRank($rank)) {
            1 => 'A',
            11 => 'J',
            12 => 'Q',
            13 => 'K',
            default => (string) $rank,
        };
    }

    /** Translated rank name for logs / UI. */
    public function rankLabel(): string
    {
        return self::rankLabelFor($this->handRank);
    }

    /** Translated label for a DT2e hand-rank integer (1–11). */
    public static function rankLabelFor(int $handRank): string
    {
        return match ($handRank) {
            self::RANK_HIGH_CARD => clienttranslate('High Card'),
            self::RANK_PAIR => clienttranslate('Pair'),
            self::RANK_TWO_PAIR => clienttranslate('Two Pair'),
            self::RANK_THREE_OF_A_KIND => clienttranslate('Three of a Kind'),
            self::RANK_STRAIGHT => clienttranslate('Straight'),
            self::RANK_FLUSH => clienttranslate('Flush'),
            self::RANK_FULL_HOUSE => clienttranslate('Full House'),
            self::RANK_FOUR_OF_A_KIND => clienttranslate('Four of a Kind'),
            self::RANK_STRAIGHT_FLUSH => clienttranslate('Straight Flush'),
            self::RANK_FIVE_OF_A_KIND => clienttranslate('Five of a Kind'),
            self::RANK_DEAD_MANS_HAND => clienttranslate("Dead Man's Hand"),
            default => clienttranslate('Unknown'),
        };
    }

    /** Compact face string for the game log, e.g. "A♣ 3♦ 7♠ J♣ K♠". */
    public function formatCards(): string
    {
        $parts = [];
        foreach ($this->faces as $face) {
            $parts[] = self::formatFace($face['rank'], $face['suit']);
        }

        return implode(' ', $parts);
    }

    public static function formatFace(int $rank, string $suit): string
    {
        $rankLabel = self::formatRank($rank);

        $symbol = match (self::normalizeSuit($suit)) {
            self::SUIT_SPADES => '♠',
            self::SUIT_HEARTS => '♥',
            self::SUIT_CLUBS => '♣',
            self::SUIT_DIAMS => '♦',
            default => '?',
        };

        return $rankLabel . $symbol;
    }

    public static function normalizeSuit(string $suit): string
    {
        $trimmed = trim($suit);
        return match (strtolower($trimmed)) {
            'spades', 's', '♠' => self::SUIT_SPADES,
            'hearts', 'h', '♥' => self::SUIT_HEARTS,
            'clubs', 'c', '♣' => self::SUIT_CLUBS,
            'diams', 'diamonds', 'd', '♦' => self::SUIT_DIAMS,
            default => $trimmed,
        };
    }

    public static function normalizeRank(int $rank): int
    {
        if ($rank < 1) {
            return 1;
        }
        if ($rank > 13) {
            return 13;
        }

        return $rank;
    }

    /**
     * @param list<array{suit: string, rank: int}> $fixed
     */
    private static function assignJokers(
        array $fixed,
        int $jokerCount,
        bool $minimizeForLowball,
        bool $isCheatin
    ): self {
        $options = self::allFaceOptions();
        $best = null;

        if ($jokerCount === 1) {
            foreach ($options as $face) {
                $candidate = self::evaluateNormalized([...$fixed, $face], $isCheatin);
                $best = self::pickPreferred($best, $candidate, $minimizeForLowball);
            }
        } elseif ($jokerCount === 2) {
            foreach ($options as $a) {
                foreach ($options as $b) {
                    $candidate = self::evaluateNormalized([...$fixed, $a, $b], $isCheatin);
                    $best = self::pickPreferred($best, $candidate, $minimizeForLowball);
                }
            }
        } else {
            throw new SystemException('PokerHand supports at most two jokers');
        }

        if ($best === null) {
            throw new SystemException('PokerHand could not assign jokers');
        }

        return $best;
    }

    /**
     * @return list<array{suit: string, rank: int}>
     */
    private static function allFaceOptions(): array
    {
        $options = [];
        foreach (self::SUITS as $suit) {
            for ($rank = 1; $rank <= 13; $rank++) {
                $options[] = ['suit' => $suit, 'rank' => $rank];
            }
        }

        return $options;
    }

    private static function pickPreferred(?self $current, self $candidate, bool $minimizeForLowball): self
    {
        if ($current === null) {
            return $candidate;
        }

        $cmp = $candidate->compareTo($current);
        if ($minimizeForLowball) {
            return $cmp < 0 ? $candidate : $current;
        }

        return $cmp > 0 ? $candidate : $current;
    }

    /**
     * @param list<array{suit: string, rank: int}> $faces
     */
    private static function evaluateNormalized(array $faces, bool $isCheatin = false): self
    {
        if (self::isDeadMansHand($faces)) {
            return new self(self::RANK_DEAD_MANS_HAND, [], $faces, $isCheatin);
        }

        $ranks = array_map(static fn(array $f): int => $f['rank'], $faces);
        rsort($ranks, SORT_NUMERIC);

        $counts = array_count_values($ranks);

        $isFlush = self::isFlush($faces);
        $straightHigh = self::straightHigh($ranks);
        $isStraight = $straightHigh !== null;

        $rankWithCount = static function (array $counts, int $want): ?int {
            $matches = [];
            foreach ($counts as $rank => $count) {
                if ($count === $want) {
                    $matches[] = (int) $rank;
                }
            }
            if ($matches === []) {
                return null;
            }
            rsort($matches, SORT_NUMERIC);

            return $matches[0];
        };

        if (in_array(5, $counts, true)) {
            $value = $rankWithCount($counts, 5);

            return new self(self::RANK_FIVE_OF_A_KIND, [(int) $value], $faces, $isCheatin);
        }

        if ($isStraight && $isFlush) {
            return new self(self::RANK_STRAIGHT_FLUSH, [$straightHigh], $faces, $isCheatin);
        }

        if (in_array(4, $counts, true)) {
            $quad = (int) $rankWithCount($counts, 4);
            $kicker = 0;
            foreach ($ranks as $rank) {
                if ($rank !== $quad) {
                    $kicker = $rank;
                    break;
                }
            }

            return new self(self::RANK_FOUR_OF_A_KIND, [$quad, $kicker], $faces, $isCheatin);
        }

        if (in_array(3, $counts, true) && in_array(2, $counts, true)) {
            $trips = (int) $rankWithCount($counts, 3);
            $pair = (int) $rankWithCount($counts, 2);

            return new self(self::RANK_FULL_HOUSE, [$trips, $pair], $faces, $isCheatin);
        }

        if ($isFlush) {
            return new self(self::RANK_FLUSH, $ranks, $faces, $isCheatin);
        }

        if ($isStraight) {
            return new self(self::RANK_STRAIGHT, [$straightHigh], $faces, $isCheatin);
        }

        if (in_array(3, $counts, true)) {
            $trips = (int) $rankWithCount($counts, 3);
            $kickers = [];
            foreach ($ranks as $rank) {
                if ($rank !== $trips) {
                    $kickers[] = $rank;
                }
            }

            return new self(self::RANK_THREE_OF_A_KIND, [$trips, ...$kickers], $faces, $isCheatin);
        }

        $pairs = [];
        foreach ($counts as $rank => $count) {
            if ($count === 2) {
                $pairs[] = (int) $rank;
            }
        }
        rsort($pairs, SORT_NUMERIC);

        if (count($pairs) >= 2) {
            $kicker = 0;
            foreach ($ranks as $rank) {
                if ($rank !== $pairs[0] && $rank !== $pairs[1]) {
                    $kicker = $rank;
                    break;
                }
            }

            return new self(self::RANK_TWO_PAIR, [$pairs[0], $pairs[1], $kicker], $faces, $isCheatin);
        }

        if (count($pairs) === 1) {
            $pair = $pairs[0];
            $kickers = [];
            foreach ($ranks as $rank) {
                if ($rank !== $pair) {
                    $kickers[] = $rank;
                }
            }

            return new self(self::RANK_PAIR, [$pair, ...$kickers], $faces, $isCheatin);
        }

        return new self(self::RANK_HIGH_CARD, $ranks, $faces, $isCheatin);
    }

    /**
     * @param list<array{suit: string, rank: int}> $faces
     */
    private static function isDeadMansHand(array $faces): bool
    {
        $needed = [
            self::SUIT_CLUBS . ':1',
            self::SUIT_SPADES . ':1',
            self::SUIT_CLUBS . ':8',
            self::SUIT_SPADES . ':8',
            self::SUIT_DIAMS . ':11',
        ];
        $have = [];
        foreach ($faces as $face) {
            $have[] = $face['suit'] . ':' . $face['rank'];
        }
        sort($needed);
        sort($have);

        return $needed === $have;
    }

    /**
     * @param list<array{suit: string, rank: int}> $faces
     */
    private static function isFlush(array $faces): bool
    {
        $suit = $faces[0]['suit'];
        foreach ($faces as $face) {
            if ($face['suit'] !== $suit) {
                return false;
            }
        }

        return true;
    }

    /**
     * Ace-low only (A-2-3-4-5). No broadway straights — aces are always low.
     *
     * @param list<int> $ranksDesc
     */
    private static function straightHigh(array $ranksDesc): ?int
    {
        $unique = array_values(array_unique($ranksDesc));
        if (count($unique) !== 5) {
            return null;
        }

        sort($unique, SORT_NUMERIC);
        for ($i = 1; $i < 5; $i++) {
            if ($unique[$i] !== $unique[$i - 1] + 1) {
                return null;
            }
        }

        return $unique[4];
    }
}
