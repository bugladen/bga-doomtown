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
 * Base for printed card Actions (Noon / Shootout). Namespace cards\actions so it
 * does not collide with the Action card type (hand plays).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\actions;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\world\events\Event;

abstract class Action
{
    public function __construct()
    {
    }

    public function handleEvent(Event $event): void
    {
    }

    public function eventCheck(Event $event): void
    {
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        return [];
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
    }

    public function actFromActionPass(Game $game, int $state): void
    {
    }
}
