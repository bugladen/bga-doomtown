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
 * Goods card type — optional bullet / influence / shooter bonuses while attached.
 * Concrete goods set printed values in their constructors.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards;

use Bga\Games\doomtown\Game;

abstract class Goods extends Card
{
    public ?int $Bullets = null;
    public ?int $Influence = null;
    public ?int $Control = null;

    /** Empty, or "Bonus" when the goods grants a shooter bonus. */
    public string $Shooter = '';

    public function __construct()
    {
        parent::__construct();

        $this->Type = clienttranslate('Goods');
        $this->TypeCode = 'goods';
    }

    public function getPropertyArray(Game $game): array
    {
        $properties = parent::getPropertyArray($game);
        // WHY: Re-read printed combat stats from the class so card-data fixes
        // (e.g. Pearl-Handled Stud +0) show on refresh without re-creating rows.
        $printed = $this->printedCombatStats();
        $properties['bullets'] = $printed['bullets'];
        $properties['influence'] = $printed['influence'];
        $properties['control'] = $printed['control'];
        $properties['shooter'] = $printed['shooter'];

        return $properties;
    }

    /**
     * @return array{bullets: ?int, influence: ?int, control: ?int, shooter: string}
     */
    private function printedCombatStats(): array
    {
        try {
            $class = static::class;
            /** @var Goods $fresh */
            $fresh = new $class();

            return [
                'bullets' => $fresh->Bullets,
                'influence' => $fresh->Influence,
                'control' => $fresh->Control,
                'shooter' => $fresh->Shooter,
            ];
        } catch (\Throwable) {
            return [
                'bullets' => $this->Bullets,
                'influence' => $this->Influence,
                'control' => $this->Control,
                'shooter' => $this->Shooter,
            ];
        }
    }
}
