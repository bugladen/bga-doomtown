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
 * Framework event: leave the event hub via a named gamestate transition.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventTransition extends Event
{
    public string $transition = '';
    public int $playerId = 0;
    public int $sourceId = 0;
    public string $internalId = '';

    public function __construct()
    {
        parent::__construct();
        $this->priority = self::TRANSITION_PRIORITY;
    }

    public function getPlayerId(): ?int
    {
        return $this->playerId ?: null;
    }
}
