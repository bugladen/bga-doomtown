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
 * A Job was announced (DT2e Jobs step 1). Informational — cards react in handleEvent.
 * Fires before EventActionTriggered so "when a job is announced" effects see the
 * Job before its mark / posse steps begin. No EventHub mutation.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventJobAnnounced extends Event
{
    /** Player running the Job. */
    public int $playerId = 0;
    /** Dude chosen to lead (0 when the Job has no leader yet). */
    public int $leaderId = 0;
    /** Card whose ability is the Job (hand Action card or card in play). */
    public int $cardId = 0;
    /** Job ability id on that card. */
    public string $actionId = '';

    public function getPlayerId(): ?int
    {
        return $this->playerId ?: null;
    }
}
