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
 * A Dude left play into its owner's Boot Hill (aced).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventDudeAced extends Event
{
    public int $dudeId = 0;
    public string $fromLocation = '';
    /** Owner whose Boot Hill receives the Dude. */
    public int $ownerId = 0;
    /** Card that caused the ace, or 0 for a framework action. */
    public int $sourceId = 0;
    /** True when the ace is an effect rather than a cost. */
    public bool $asEffect = false;

    public function __construct()
    {
        parent::__construct();
        $this->runEventHubAfterCards = true;
    }
}
