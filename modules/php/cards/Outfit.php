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
 * Outfit card type — starting wealth (stash) and production.
 * Concrete outfits set printed values in their constructors.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards;

use Bga\Games\doomtown\Game;

abstract class Outfit extends Card
{
    public int $Production = 0;
    public int $ModifiedProduction = 0;
    public int $Wealth = 0;

    public function __construct()
    {
        parent::__construct();

        $this->Type = clienttranslate('Outfit');
        $this->TypeCode = 'outfit';
    }

    public function resetCard(): void
    {
        parent::resetCard();
        $this->ModifiedProduction = $this->Production;
    }

    public function getPropertyArray(Game $game): array
    {
        $properties = parent::getPropertyArray($game);
        $properties['production'] = $this->Production;
        $properties['modifiedProduction'] = $this->ModifiedProduction;
        $properties['wealth'] = $this->Wealth;
        if ($this instanceof IHasActions) {
            $this->addActionProperties($game, $properties);
        }
        if ($this instanceof IHasReacts) {
            $this->addReactProperties($game, $properties);
        }

        return $properties;
    }
}
