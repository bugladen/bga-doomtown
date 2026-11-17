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
 * Fired at the start of each day (NEW_DAY). Cards reset per-day flags here.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventNewDay extends Event
{
    public int $dayNumber;

    public function __construct()
    {
        parent::__construct();
        $this->dayNumber = 0;
    }
}
