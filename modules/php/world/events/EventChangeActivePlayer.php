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
 * Framework event: change the active player while draining the event queue.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventChangeActivePlayer extends Event
{
    public int $playerId = 0;

    public function __construct()
    {
        parent::__construct();
        $this->priority = self::CHANGE_ACTIVE_PLAYER_PRIORITY;
    }
}
