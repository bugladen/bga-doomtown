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
 * Base for printed card Reacts (7s5s Reaction pattern; Doomtown text says React).
 * Namespace cards\reacts so it does not collide with hand React Action cards later.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\reacts;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\world\events\Event;

abstract class React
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

    public function getReactDescription(Game $game): string
    {
        return '';
    }

    /**
     * @return list<array{text: string, react: string, disabled?: bool}>
     */
    public function getReactButtonProperties(Game $game): array
    {
        return [];
    }

    /**
     * @return array{text: string, react: string}
     */
    public function createButtonProperty(Game $game, string $text, string $reactId): array
    {
        return [
            'text' => $text,
            'react' => $reactId,
        ];
    }

    public function performReact(Game $game, int $state, string $internalId, string $reactId): void
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromReact(Game $game, int $state, string $stateName): array
    {
        return [];
    }
}
