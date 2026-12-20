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
 * A shootout has ended (DT2e Shootout Resolution / Flee / empty posse).
 * Informational — cards with "after this shootout" text (e.g. Gunslinger token _24261)
 * react in handleEvent. Fires before shootout globals are cleared and before Job posse
 * lists are synced.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventShootoutEnded extends Event
{
    /** Location where the shootout took place (e.g. Town Square, Deed-12, Home-1). */
    public string $location = '';
    /** Player who led the shootout / call-out / job. */
    public int $leaderPlayerId = 0;
    /** Opposing player (mark's controller). */
    public int $markPlayerId = 0;
    /** Whether this shootout was opposing a Job. */
    public bool $isJob = false;
    /** Whether the leader's posse survived while the mark's posse was empty. */
    public bool $leaderWon = false;
}
