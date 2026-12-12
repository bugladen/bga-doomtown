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
 * A Wanted Dude stopped being Wanted. Fired from setBountyOnDude(…, 0) and from
 * leaving play (ace / discard via EventHub capture before resetCard). Always paired
 * with EventDudeBountyChanged for the amount drop.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventDudeNoLongerWanted extends Event
{
    public int $dudeId = 0;
    /** Controller at the moment the Dude stopped being wanted. */
    public int $controllerId = 0;
    /** Bounty the Dude had just before losing it. */
    public int $bounty = 0;
    public int $sourceId = 0;

    public function __construct()
    {
        parent::__construct();
        $this->runEventHubAfterCards = true;
    }
}
