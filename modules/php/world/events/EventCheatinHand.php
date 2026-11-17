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
 * Fired when a player reveals a cheatin' (illegal) draw hand. Cards may React
 * with traits / Cheatin' Resolutions while this event drains.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventCheatinHand extends Event
{
    /** Player who revealed the cheatin' hand. */
    public int $playerId;

    /** DT2e hand rank (1–11) of the cheatin' hand. */
    public int $handRank;

    public function __construct()
    {
        parent::__construct();
        $this->playerId = 0;
        $this->handRank = 0;
    }
}
