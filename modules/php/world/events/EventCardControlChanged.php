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
 * A card's ModifiedControl value changed (any previous → new) — Dudes today, Deeds when
 * they gain mid-game control modifiers.
 *
 * WHY amount-delta (not a 0↔positive edge only): continuous "While has a control point"
 * traits (Miranda _24082) and future reacts need every change — BonusControl grants,
 * TurnControl grant/clear, goods attach/detach that contribute Control, and future deed
 * CP effects. Client still uses dudeControlChanged / deed-side notifies; this event is
 * for card / hub reactions.
 *
 * WHY Card (not Dude-only): printed Control lives on both Dude and Deed; effect-granted
 * CP is Dude-only today but Deeds will need the same react path without a second event.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventCardControlChanged extends Event
{
    public int $cardId = 0;
    /** Controller (not owner) at the moment control changed. */
    public int $controllerId = 0;
    /** ModifiedControl before the change. */
    public int $previousControl = 0;
    /** ModifiedControl after the change. */
    public int $control = 0;
    /** Card that caused it, or 0 for a framework rule / Studio. */
    public int $sourceId = 0;

    public function __construct()
    {
        parent::__construct();
        // WHY: control is already persisted by the caller; cards react first, hub may sync.
        $this->runEventHubAfterCards = true;
    }
}
