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
 * Cards were discarded from a revealed draw hand and replaced from the owner's deck.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventDrawHandCardsReplaced extends Event
{
    /** Player whose draw hand changed. */
    public int $playerId = 0;
    /** Card that caused the replacement, or 0 if none. */
    public int $sourceCardId = 0;
    /** True during Lowball, so the hub ranks the new hand for Lowball. */
    public bool $lowball = false;

    /** @var list<int> */
    public array $discardedCardIds = [];

    /** @var list<int> */
    public array $drawnCardIds = [];

    public function __construct()
    {
        parent::__construct();
        // WHY: The cards are already moved; cards react first, hub notifies.
        $this->runEventHubAfterCards = true;
    }
}
