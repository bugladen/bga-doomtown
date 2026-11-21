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
 * Fired at the start of Nightfall (after Sundown end events drain).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventNightfallBegin extends Event
{
    public function __construct()
    {
        parent::__construct();
    }
}
