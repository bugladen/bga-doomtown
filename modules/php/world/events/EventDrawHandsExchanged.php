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
 * Two players exchanged their draw hands (Lowball or shootout).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventDrawHandsExchanged extends Event
{
    /** Player who caused the exchange. */
    public int $playerId = 0;
    /** Player whose draw hand was exchanged with $playerId. */
    public int $otherPlayerId = 0;
    /** Card that caused the exchange, or 0 if none. */
    public int $sourceCardId = 0;
    /** True during Lowball, so the hub ranks the new hands for Lowball. */
    public bool $lowball = false;

    public function __construct()
    {
        parent::__construct();
        // WHY: The cards are already moved; cards react first, hub notifies.
        $this->runEventHubAfterCards = true;
    }
}
