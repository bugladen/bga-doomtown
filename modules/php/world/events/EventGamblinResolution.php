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
 * Fired after Lowball resolve (hands revealed, Dealer set). Cards may React here.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventGamblinResolution extends Event
{
    /** Player who won Lowball and is now Dealer. */
    public int $dealerId;

    /**
     * Final hand ranks by player id (DT2e 1–11) after redraws.
     *
     * @var array<int, int>
     */
    public array $handRanks;

    public function __construct()
    {
        parent::__construct();
        $this->dealerId = 0;
        $this->handRanks = [];
    }
}
