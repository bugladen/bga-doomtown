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
        $properties['bullets'] = $this->Bullets;
        $properties['influence'] = $this->Influence;
        $properties['shooter'] = $this->Shooter;

        return $properties;
    }
}
