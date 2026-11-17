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
 * Fired at the end of the Production phase (after collecting Ghost Rock).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventProductionPhaseEnd extends Event
{
    public function __construct()
    {
        parent::__construct();
    }
}
