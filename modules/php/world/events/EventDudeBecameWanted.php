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
 * A Dude went from 0 bounty to Wanted (rulebook Bounty & Wanted: bounty > 0 ⇒ wanted).
 * Fired only on the 0 → positive edge — further bounty on an already-wanted Dude does not
 * change anyone's wanted count, so it does not fire this. Amount changes always also
 * queue EventDudeBountyChanged (via setBountyOnDude).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventDudeBecameWanted extends Event
{
    public int $dudeId = 0;
    /** Controller (not owner) — "wanted dudes you control" keys off control. */
    public int $controllerId = 0;
    /** Bounty the Dude has now. */
    public int $bounty = 0;
    /** Card that caused it, or 0 for a framework rule (e.g. Private shootout). */
    public int $sourceId = 0;

    public function __construct()
    {
        parent::__construct();
        // WHY: bounty is already persisted by the caller; the hub only syncs the UI
        // (and lets cards react first).
        $this->runEventHubAfterCards = true;
    }
}
