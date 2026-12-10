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
 * An Action was paid for / announced and should begin resolving (7s EventActionTriggered).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventActionTriggered extends Event
{
    public int $playerId = 0;
    public int $leaderId = 0;
    public int $cardId = 0;
    public string $actionId = '';

    public function __construct()
    {
        parent::__construct();
    }

    public function getPlayerId(): ?int
    {
        return $this->playerId ?: null;
    }
}
