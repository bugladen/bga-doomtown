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
 * A card's ModifiedProduction value changed (any previous → new) — Deeds today
 * (printed + continuous ability bonuses + timed Production-phase effects).
 *
 * WHY amount-delta (not an edge only): Production payout, continuous While
 * production (Long Strides Ranch _24117), and timed ±production (The Orphanage
 * _24111) all need every change. Client deedProductionChanged stays caller-owned
 * for now; this event is for card / hub reactions.
 *
 * WHY Card (not Deed-only): printed Production lives on both Outfit and Deed;
 * effect-granted production is Deed-only today but Outfits will need the same
 * react path without a second event.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventCardProductionChanged extends Event
{
    public int $cardId = 0;
    /** Controller (not owner) at the moment production changed. */
    public int $controllerId = 0;
    /** ModifiedProduction before the change. */
    public int $previousProduction = 0;
    /** ModifiedProduction after the change. */
    public int $production = 0;
    /** Card that caused it, or 0 for a framework rule / Studio. */
    public int $sourceId = 0;

    public function __construct()
    {
        parent::__construct();
        // WHY: production is already persisted by the caller; cards react first, hub may sync.
        $this->runEventHubAfterCards = true;
    }
}
