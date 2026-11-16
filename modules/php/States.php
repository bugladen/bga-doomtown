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
 * Named numeric IDs for entries in states.inc.php.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown;

class States
{
    const GAME_SETUP = 1;
    const DECK_PICKER = 2;

    const BUILD_TABLE = 4;
    const SETUP_TABLE = 5;
    const SETUP_TABLE_EVENTS = 6;
    const TOSS_COIN = 7;
    const CHOOSE_STARTING_DUDES = 8;
    const AFTER_STARTING_DUDES = 9;
    const CHOOSE_CORE_DEED_SIDE = 10;
    /** DT2e setup step 5: shuffle decks and draw five-card play hands. */
    const DRAW_PLAY_HANDS = 11;
    /** Start of a day: set Day / Phase for Gamblin'. */
    const NEW_DAY = 12;
    /** Gamblin' / Lowball: ante, draw hands, then players confirm. */
    const GAMBLIN = 13;

    const END_GAME = 99;
}
