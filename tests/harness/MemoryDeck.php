<?php

namespace Bga\Games\doomtown\Tests\Harness;

use Bga\Games\doomtown\Game;

/**
 * Ordered pile stand-in for the BGA Deck component.
 * Index 0 = bottom, last index = top.
 */
class MemoryDeck
{
    private static ?Game $current = null;

    /** @var array<string, list<array{id:int,location:string,location_arg:int}>> */
    private array $piles = [];

    /** @var array<int, array{id:int,location:string,location_arg:int}> */
    private array $byId = [];

    public function __construct(private Game $host)
    {
        self::$current = $host;
    }

    public static function currentGame(): Game
    {
        if (self::$current === null) {
            throw new \RuntimeException('MemoryDeck: no current FakeGame');
        }
        return self::$current;
    }

    public function countCardsInLocation($location): int
    {
        return count($this->piles[(string) $location] ?? []);
    }

    public function getCard($id): ?array
    {
        $id = (int) $id;
        return $this->byId[$id] ?? null;
    }

    public function moveCard($cardId, $location, $locationArg = 0): void
    {
        $cardId = (int) $cardId;
        $location = (string) $location;
        $this->remove($cardId);
        if (!isset($this->piles[$location])) {
            $this->piles[$location] = [];
        }
        $this->piles[$location][] = [
            'id' => $cardId,
            'location' => $location,
            'location_arg' => (int) $locationArg,
        ];
        $this->reindexArgs($location);
    }

    /**
     * @return array<int, array{id:int,location:string,location_arg:int}>
     */
    public function getCardsInLocation($location, $locationArg = null, $orderBy = null): array
    {
        $pile = $this->piles[(string) $location] ?? [];
        if ($locationArg !== null) {
            $pile = array_values(array_filter(
                $pile,
                fn(array $row) => (int) $row['location_arg'] === (int) $locationArg
            ));
        }
        if ($orderBy === 'card_location_arg') {
            usort($pile, static fn(array $a, array $b): int => $a['location_arg'] <=> $b['location_arg']);
        }
        $rows = [];
        foreach ($pile as $row) {
            $rows[$row['id']] = $row;
        }
        return $rows;
    }

    public function shuffle($location, $playerId = null): void
    {
        unset($playerId);
        $location = (string) $location;
        $this->host->deckShuffles[] = $location;
        if (isset($this->piles[$location]) && count($this->piles[$location]) > 1) {
            $this->piles[$location] = array_reverse(array_values($this->piles[$location]));
            $this->reindexArgs($location);
        }
    }

    /**
     * Top of pile = last index (same as BGA Deck / 7s5s MemoryDeck).
     *
     * @return array{id:int,location:string,location_arg:int}|null
     */
    public function getCardOnTop($location): ?array
    {
        $pile = $this->piles[(string) $location] ?? [];
        if ($pile === []) {
            return null;
        }

        return $pile[count($pile) - 1];
    }

    /**
     * Move a card to the top ($bOnTop true) or bottom of a location pile.
     * Index 0 = bottom, last index = top — matches getCardOnTop.
     */
    public function insertCardOnExtremePosition($cardId, $location, $bOnTop): void
    {
        $cardId = (int) $cardId;
        $location = (string) $location;
        $this->remove($cardId);
        if (!isset($this->piles[$location])) {
            $this->piles[$location] = [];
        }
        $row = [
            'id' => $cardId,
            'location' => $location,
            'location_arg' => 0,
        ];
        if ($bOnTop) {
            $this->piles[$location][] = $row;
        } else {
            array_unshift($this->piles[$location], $row);
        }
        $this->reindexArgs($location);
    }

    private function remove(int $cardId): void
    {
        if (!isset($this->byId[$cardId])) {
            return;
        }
        $loc = $this->byId[$cardId]['location'];
        $this->piles[$loc] = array_values(array_filter(
            $this->piles[$loc] ?? [],
            fn(array $row) => $row['id'] !== $cardId
        ));
        $this->reindexArgs($loc);
        unset($this->byId[$cardId]);
    }

    private function reindexArgs(string $location): void
    {
        if (!isset($this->piles[$location])) {
            $this->piles[$location] = [];
            return;
        }
        $this->piles[$location] = array_values($this->piles[$location]);
        foreach ($this->piles[$location] as $i => $row) {
            $row['location_arg'] = $i;
            $this->piles[$location][$i] = $row;
            $this->byId[$row['id']] = $row;
        }
    }
}
