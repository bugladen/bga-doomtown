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
 * Cards that expose Noon / Shootout Actions (7s5s IHasActions pattern).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards;

use Bga\Games\doomtown\cards\actions\Action;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\Game;

interface IHasActions
{
    /**
     * @return list<Action>
     */
    public function getActions(): array;

    public function addActionProperties(Game $game, array &$properties): void;

    public function anyActionsAvailable(): bool;

    public function getActionById(string $id): ?Action;

    /**
     * @return list<string>
     */
    public function getActionNames(bool $includeAvailable = false): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function getActionsArray(Game $game, bool $mustBeAvailable = false): array;

    public function updateActionOwnerIds(int $id): void;

    public function addAction(CardAction $action, Game $game, bool $notify = true): void;

    public function removeAction(CardAction $action, Game $game, bool $notify = true): void;
}
