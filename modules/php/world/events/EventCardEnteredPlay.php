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
 * A card enters play (attached Goods, recruited Dude, played Deed, etc.).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventCardEnteredPlay extends Event
{
    public int $cardId = 0;
    public int $playerId = 0;
    public string $location = '';
    public string $reason = '';

    public function __construct()
    {
        parent::__construct();
        $this->runEventHubAfterCards = true;
    }
}
