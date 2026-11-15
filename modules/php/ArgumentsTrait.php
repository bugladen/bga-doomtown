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
     * @return array{availableOutfits: list<array{id: string, name: string}>, takenOutfits: array<string, int>}
     */
    public function argDeckPicker(): array
    {
        $taken = $this->getTakenOutfits();
        $available = [];

        foreach ($this->outfits as $outfitId => $outfit) {
            if (!isset($taken[$outfitId])) {
                $available[] = [
                    'id' => $outfit['id'],
                    'name' => $outfit['name'],
                ];
            }
        }

        return [
            'availableOutfits' => $available,
            'takenOutfits' => $taken,
        ];
    }
}
