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
 * A Shootout Hex cast finished (skill test + printed success/fail effects).
 * Informational — Reacts such as Dave (_24086) listen in handleEvent.
 * No EventHub mutation.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventHexCastResolved extends Event
{
    /** Controller who cast the Hex. */
    public int $playerId = 0;
    /** Dude who cast (Hex host). */
    public int $dudeId = 0;
    /** Hex spell card id. */
    public int $hexId = 0;
    /** Skill-test success. */
    public bool $success = false;
    /** Success margin (0 on fail / exact). */
    public int $margin = 0;
}
