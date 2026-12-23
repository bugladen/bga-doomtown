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
 * A player's shootout hand rank was modified by a card effect (raise or lower).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventShootoutHandRankChanged extends Event
{
    public int $playerId = 0;
    /** Effective hand rank (1–11) before this modification. */
    public int $oldRank = 1;
    /** Effective hand rank (1–11) after this modification (clamped 1–11). */
    public int $newRank = 1;
    /** Signed rank delta applied (+N raise, -N lower). */
    public int $delta = 0;
    /** Card that caused the modification, or 0 if none. */
    public int $sourceCardId = 0;

    public function __construct()
    {
        parent::__construct();
        // WHY: Rank delta is already persisted by raiseShootoutHandRank; cards react first, hub notifies.
        $this->runEventHubAfterCards = true;
    }
}
