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
 * Fired when Sundown ends after the victory check (DT2e: after-sundown traits/abilities).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventSundownEnd extends Event
{
    public function __construct()
    {
        parent::__construct();
    }
}
