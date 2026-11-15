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
}
