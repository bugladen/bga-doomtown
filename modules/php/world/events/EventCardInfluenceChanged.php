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
 * A card's ModifiedInfluence value changed (any previous → new) — Dudes today
 * (printed + goods + continuous ability bonuses).
 *
 * WHY amount-delta (not an edge only): grit, deed contests, upkeep surcharges, and
 * future reacts need every change — Fancy New Hat attach/detach, Miranda _24082
 * "While has a control point" ±1, and any later BonusInfluence-style grants.
 * EventHub sends dudeInfluenceChanged so the board badge and panel Influence
 * stay in sync on every ModifiedInfluence delta (Hustings, goods, Miranda, Turn*).
 *
 * WHY Card (not Dude-only): matches EventCardControlChanged naming; influence is a
 * card anatomy field even though only Dudes expose ModifiedInfluence today.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventCardInfluenceChanged extends Event
{
    public int $cardId = 0;
    /** Controller (not owner) at the moment influence changed. */
    public int $controllerId = 0;
    /** ModifiedInfluence before the change. */
    public int $previousInfluence = 0;
    /** ModifiedInfluence after the change. */
    public int $influence = 0;
    /** Card that caused it, or 0 for a framework rule / Studio. */
    public int $sourceId = 0;

    public function __construct()
    {
        parent::__construct();
        // WHY: influence is already persisted by refresh; cards react first, hub may sync.
        $this->runEventHubAfterCards = true;
    }
}
