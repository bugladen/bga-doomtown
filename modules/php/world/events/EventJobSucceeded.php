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
 * A Job succeeded (DT2e Jobs: unopposed, or the leader's posse won the shootout).
 * Informational — cards react in handleEvent. Fires before the leader posse goes home
 * and before the Job's "if successful" text resolves. No EventHub mutation.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventJobSucceeded extends Event
{
    /** Player who ran the Job (leader's controller). */
    public int $playerId = 0;
    /** Dude that led the Job. */
    public int $leaderId = 0;
    /** Dude marked by the Job (0 when the Job had no mark). */
    public int $markId = 0;
    /** Card whose ability is the Job (hand Action card or card in play). */
    public int $cardId = 0;
    /** Job ability id on that card. */
    public string $actionId = '';

    public function getPlayerId(): ?int
    {
        return $this->playerId ?: null;
    }
}
