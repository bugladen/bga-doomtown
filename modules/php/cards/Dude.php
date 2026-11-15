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
 * Dude card type — bullets, influence, upkeep, and shooter rating.
 * Concrete dudes set printed values in their constructors.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards;

abstract class Dude extends Card
{
    public int $Bullets = 0;
    public int $Influence = 0;
    public int $Upkeep = 0;

    /** "Stud" or "Draw". */
    public string $Shooter = '';

    public function __construct()
    {
        parent::__construct();

        $this->Type = clienttranslate('Dude');
        $this->TypeCode = 'dude';
    }
}
