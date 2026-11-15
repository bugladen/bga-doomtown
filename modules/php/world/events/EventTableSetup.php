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
 * Fired once after decks are built — cards with "during setup" text react here
 * (e.g. Grifter abilities once starting posse selection exists).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventTableSetup extends Event
{
    public function __construct()
    {
        parent::__construct();
    }
}
