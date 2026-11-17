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
 * A card left play into its owner's discard pile (not Boot Hill).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventCardDiscardedFromPlay extends Event
{
    public int $cardId = 0;
    public string $fromLocation = '';
    /** Owner whose discard pile receives the card. */
    public int $ownerId = 0;
    /** Card that caused the discard, or 0 for a framework action. */
    public int $sourceId = 0;
    /** True when the discard is an effect rather than a cost. */
    public bool $asEffect = false;

    public function __construct()
    {
        parent::__construct();
        $this->runEventHubAfterCards = true;
    }
}
