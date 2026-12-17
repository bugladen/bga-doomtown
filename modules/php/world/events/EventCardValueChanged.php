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
 * A card's ModifiedValue changed (any previous → new).
 *
 * WHY amount-delta (not an edge only): grit, skill tests, Techniques, and future
 * reacts need every change — Cattle Market _24122 location ±3, Kung Fu folds at
 * reset, and later ±value effects. Client hover uses cardValueChanged; this event
 * is for card / hub reactions.
 *
 * WHY Card (not Dude-only): every deck card has a poker value; in-play modifiers
 * hit dudes most today but goods/deeds can expose ModifiedValue the same way.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventCardValueChanged extends Event
{
    public int $cardId = 0;
    /** Controller (not owner) at the moment value changed. */
    public int $controllerId = 0;
    /** ModifiedValue before the change. */
    public int $previousValue = 0;
    /** ModifiedValue after the change. */
    public int $value = 0;
    /** Card that caused it, or 0 for a framework rule / Studio. */
    public int $sourceId = 0;

    public function __construct()
    {
        parent::__construct();
        // WHY: value is already persisted by the caller; cards react first, hub may sync.
        $this->runEventHubAfterCards = true;
    }
}
