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
 * Cards that expose printed Reacts (7s5s IHasReactions pattern; Doomtown = React).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards;

use Bga\Games\doomtown\cards\reacts\CardReact;
use Bga\Games\doomtown\cards\reacts\React;
use Bga\Games\doomtown\Game;

interface IHasReacts
{
    /**
     * @return list<React>
     */
    public function getReacts(): array;

    public function addReactProperties(Game $game, array &$properties): void;

    public function anyReactsAvailable(): bool;

    public function getReactById(string $id): ?React;

    /**
     * @return list<string>
     */
    public function getReactNames(bool $includeAvailable = false): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function getReactsArray(Game $game, bool $mustBeAvailable = false): array;

    public function updateReactOwnerIds(int $id): void;

    public function addReact(CardReact $react, Game $game, bool $notify = true): void;

    public function removeReact(CardReact $react, Game $game, bool $notify = true): void;

    public function reactFromCard(Game $game, int $state, string $internalId, string $reactId): void;

    /**
     * @param array<string, mixed> $args
     */
    public function updateArgsFromReact(
        Game $game,
        array &$args,
        int $state,
        string $stateName,
        string $internalId
    ): void;
}
