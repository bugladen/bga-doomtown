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
 * Fired when High Noon ends (after sequential passes), before Sundown.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventHighNoonEnd extends Event
{
    public function __construct()
    {
        parent::__construct();
    }
}
