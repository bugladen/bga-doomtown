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
 * A Dude enters a posse (shootout or job). Informational — cards mill / pay / become stud
 * in handleEvent. No EventHub mutation (posse lists already updated by the caller).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventDudeJoinedPosse extends Event
{
    public int $dudeId = 0;
    /** Controller of the posse side the Dude joined. */
    public int $playerId = 0;
    /** 'leader' | 'mark' (job sides reuse these until jobs get their own labels). */
    public string $side = '';
    /** 'shootout' | 'job' — future-proof for job posse formation. */
    public string $context = 'shootout';
}
