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
 * A printed Action on a card was marked used or refreshed (7s5s EventActionUsed).
 * EventHub notifies the client so card-hover strikethrough stays in sync.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventActionUsed extends Event
{
    public int $playerId = 0;
    public int $ownerId = 0;
    public string $actionId = '';
    public bool $used = false;

    public function __construct()
    {
        parent::__construct();
        // WHY: State already persisted in CardAbilityTrait::setUsed; hub only syncs UI.
        $this->runEventHubAfterCards = true;
    }
}
