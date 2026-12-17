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
 * Deed card type — control and production.
 * Concrete deeds set printed values in their constructors.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards;

use Bga\Games\doomtown\Game;

abstract class Deed extends Card
{
    public int $Control = 0;
    public int $ModifiedControl = 0;
    public int $Production = 0;
    public int $ModifiedProduction = 0;

    public function __construct()
    {
        parent::__construct();

        $this->Type = clienttranslate('Deed');
        $this->TypeCode = 'deed';
    }

    public function resetCard(): void
    {
        parent::resetCard();
        $this->ModifiedControl = $this->Control;
        $this->ModifiedProduction = $this->Production;
    }

    public function getPropertyArray(Game $game): array
    {
        $properties = parent::getPropertyArray($game);
        $properties['control'] = $this->Control;
        $properties['modifiedControl'] = $this->ModifiedControl;
        $properties['production'] = $this->Production;
        $properties['modifiedProduction'] = $this->ModifiedProduction;
        // WHY: Same as Dude / Outfit — hover / client need printed Action Used state.
        if ($this instanceof IHasActions) {
            $this->addActionProperties($game, $properties);
        }

        return $properties;
    }
}
