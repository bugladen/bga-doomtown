<?php

namespace Bga\Games\doomtown\Tests\Harness;

use Bga\Games\doomtown\DeckTrait;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\LocationTrait;
use Bga\Games\doomtown\cards\Card;

/**
 * Runs the real DeckTrait against FakeGame's in-memory DB + MemoryDeck.
 */
class DeckTraitHost extends Game
{
    use DeckTrait;
    use LocationTrait;

    public function __construct()
    {
        parent::__construct();
        // Re-bind MemoryDeck current game after parent construction.
        $this->cards = new MemoryDeck($this);
    }

    /** Stub for FakeGame::getAllDatas (real impl lives on StatesTrait). */
    public function getTotalInfluenceForPlayer(int $playerId): int
    {
        unset($playerId);
        return 0;
    }

    /** Stub for FakeGame::getAllDatas (real impl lives on StatesTrait). */
    public function getTotalControlForPlayer(int $playerId): int
    {
        unset($playerId);
        return 0;
    }

    /**
     * Seed a card into DB + deck row (Location already set on the object).
     */
    public function place(Card $card, string $location, int $controllerId, ?int $id = null): Card
    {
        if ($id === null) {
            $card = $this->createCardInLocation($card->Code !== '' ? $card->Code : '24001', $location, $controllerId, $controllerId);
            // Replace with the caller's typed instance fields if needed — for real cards, create is enough.
            return $card;
        }

        $card->Id = $id;
        $card->Location = $location;
        $card->OwnerId = $controllerId;
        $card->ControllerId = $controllerId;
        $this->cardRows[$id] = [
            'card_id' => $id,
            'card_type' => $card->Code,
            'card_type_arg' => $controllerId,
            'card_location' => $location,
            'card_location_arg' => $controllerId,
            'card_serialized' => serialize($card),
        ];
        $this->cards->moveCard($id, $location, $controllerId);
        return $card;
    }
}
