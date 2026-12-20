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
 * A shootout has started (call-out or opposed Job).
 * Informational — cards with "When a shootout starts, ..." text (e.g. Sherman Mortgage _24124)
 * react in handleEvent.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventShootoutStarted extends Event
{
    /** Location where the shootout takes place (e.g. Town Square, Deed-12, Home-1). */
    public string $location = '';
    /** Player who led the shootout / call-out / job. */
    public int $leaderPlayerId = 0;
    /** Opposing player (mark's controller). */
    public int $markPlayerId = 0;
    /** Whether this shootout is opposing a Job. */
    public bool $isJob = false;
}
