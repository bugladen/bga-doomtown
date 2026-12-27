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
 * Permission event: an ability is about to reduce a Dude's influence.
 *
 * WHY a *Reducing event (not EventCardInfluenceChanged): cards such as Fancy New
 * Hat _24179 must veto before TurnInfluence / NextNoonInfluence mutate. Changed
 * fires after ModifiedInfluence has already moved. Traits (Hustings _24110) and
 * Nightfall expiry do not raise this event — they are not abilities.
 *
 * Call World::eventCheck on this event before applying the reduction so a veto
 * throws UserException to the acting player. Do not queueEvent it: queueEvent
 * swallows the throw and would let the rest of the ability continue.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventCardInfluenceReducing extends Event
{
    public int $cardId = 0;
    /** Controller (not owner) of the Dude whose influence would drop. */
    public int $controllerId = 0;
    /** Controller of the ability causing the reduction. */
    public int $playerId = 0;
    /** Ability card, or 0 when unknown. */
    public int $sourceId = 0;
    /** Positive size of the intended reduction (1 for −1 influence). */
    public int $amount = 0;
}
