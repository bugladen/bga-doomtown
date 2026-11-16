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
 * ArgumentsTrait.php
 *
 * Game-state argument providers (arg* from states.inc.php).
 *
 */
declare(strict_types=1);

namespace Bga\Games\doomtown;

trait ArgumentsTrait
{
    /**
     * @return array{
     *   availableDecks: list<array{id: string, name: string, gang: string, outfit: string}>,
     *   takenDecks: array<string, int>,
     *   takenGangs: array<string, int>
     * }
     */
    public function argDeckPicker(): array
    {
        $takenGangs = $this->getTakenGangs();
        $takenDecks = $this->getTakenDecks();
        $available = [];

        foreach ($this->getStarterDeckCatalog() as $deck) {
            if (isset($takenGangs[$deck->gang])) {
                continue;
            }
            $available[] = [
                'id' => $deck->id,
                'name' => $deck->name,
                'gang' => $deck->gang,
                'outfit' => $deck->outfit,
            ];
        }

        return [
            'availableDecks' => $available,
            'takenDecks' => $takenDecks,
            'takenGangs' => $takenGangs,
        ];
    }

    /**
     * Private per player: Ghost Rock budget (+ hand on refresh via Deck query).
     * Live hand delivery is notifyPlayer(startingChoiceHand); do not use
     * getCurrentPlayerId() for public args.
     *
     * @return array{
     *   _private: array<int, array{availableGhostRock: int, hand: list<array<string, mixed>>}>
     * }
     */
    public function argChooseStartingDudes(): array
    {
        $private = [];
        foreach (array_keys($this->loadPlayersBasicInfos()) as $playerId) {
            $playerId = (int) $playerId;
            $available = (int) $this->getUniqueValueFromDB(
                "SELECT player_available_ghost_rock FROM player WHERE player_id = {$playerId}"
            );
            $private[$playerId] = [
                'availableGhostRock' => $available,
                'hand' => $this->getCardPropertiesInPlayerHand($playerId),
            ];
        }

        return [
            '_private' => $private,
        ];
    }

    /**
     * Private per player: pending Core deed + Ghost Rock.
     *
     * @return array{
     *   _private: array<int, array{deed: ?array<string, mixed>, availableGhostRock: int}>
     * }
     */
    public function argChooseCoreDeedSide(): array
    {
        $pending = $this->getPendingCoreDeeds();
        $private = [];
        foreach (array_keys($this->loadPlayersBasicInfos()) as $playerId) {
            $playerId = (int) $playerId;
            $deed = null;
            if (isset($pending[$playerId])) {
                $deed = $this->getCardObjectFromDb($pending[$playerId])->getPropertyArray($this);
            }
            $available = (int) $this->getUniqueValueFromDB(
                "SELECT player_available_ghost_rock FROM player WHERE player_id = {$playerId}"
            );
            $private[$playerId] = [
                'deed' => $deed,
                'availableGhostRock' => $available,
            ];
        }

        return [
            '_private' => $private,
        ];
    }
}
