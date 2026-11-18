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
 * A card becomes booted (sideways / exhausted). Analogue of 7s5s EventCardEngaged.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventCardBooted extends Event
{
    public int $cardId = 0;
    public int $playerId = 0;
    public int $sourceId = 0;
    public string $abilityId = '';

    public function __construct()
    {
        parent::__construct();
        $this->runEventHubAfterCards = true;
    }
}
