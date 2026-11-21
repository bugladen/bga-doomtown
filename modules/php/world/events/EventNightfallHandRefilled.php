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
 * Fired after a player finishes the Nightfall hand-refill step (DT2e §6),
 * including when they were already at maximum hand size (0 cards drawn).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventNightfallHandRefilled extends Event
{
    public int $playerId;

    public function __construct()
    {
        parent::__construct();
        $this->playerId = 0;
    }
}
