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
 * Fired during a player's Nightfall refresh step (DT2e §6):
 * end until-end-of-turn effects and refresh abilities on their cards.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventNightfallRefresh extends Event
{
    public int $playerId;

    public function __construct()
    {
        parent::__construct();
        $this->playerId = 0;
    }
}
