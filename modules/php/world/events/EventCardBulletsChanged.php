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
 * A card's ModifiedBullets value changed (any previous → new) — Dudes today
 * (printed + TurnBullets + goods + continuous ability bonuses).
 *
 * WHY amount-delta (not an edge only): shootouts, grit, Rowdy deed contests,
 * and future reacts need every bullet change — weapon attach/detach, Charlie's
 * Place (_24116) ±2 bullets, Nightfall expiry, and continuous bullet abilities.
 *
 * WHY Card (not Dude-only): matches EventCardControlChanged / EventCardInfluenceChanged
 * naming; bullets is a card anatomy field even though only Dudes expose ModifiedBullets today.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventCardBulletsChanged extends Event
{
    public int $cardId = 0;
    /** Controller (not owner) at the moment bullets changed. */
    public int $controllerId = 0;
    /** ModifiedBullets before the change. */
    public int $previousBullets = 0;
    /** ModifiedBullets after the change. */
    public int $bullets = 0;
    /** Card that caused it, or 0 for a framework rule / Studio. */
    public int $sourceId = 0;

    public function __construct()
    {
        parent::__construct();
        // WHY: bullets is already persisted by refresh; cards react first, hub may sync.
        $this->runEventHubAfterCards = true;
    }
}
