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
 * A Dude's bounty amount changed (any previous → new, including 0 ↔ positive).
 *
 * WHY separate from EventDudeBecameWanted / EventDudeNoLongerWanted: those are Wanted
 * *status* edges only. Continuous "While bounty ≥ N" traits (Miranda _24082) and future
 * amount-keyed reacts need every delta — including 1 → 2 while already Wanted.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventDudeBountyChanged extends Event
{
    public int $dudeId = 0;
    /** Controller (not owner) at the moment bounty changed. */
    public int $controllerId = 0;
    /** Bounty before the change. */
    public int $previousBounty = 0;
    /** Bounty after the change. */
    public int $bounty = 0;
    /** Card that caused it, or 0 for a framework rule / Studio. */
    public int $sourceId = 0;

    public function __construct()
    {
        parent::__construct();
        // WHY: bounty is already persisted by the caller; cards react first, hub may sync.
        $this->runEventHubAfterCards = true;
    }
}
