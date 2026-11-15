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
 * Joker card type — used for draw hands and pulls only.
 * Concrete jokers set printed values in their constructors.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards;

abstract class Joker extends Card
{
    public function __construct()
    {
        parent::__construct();

        $this->Type = clienttranslate('Joker');
        $this->TypeCode = 'joker';
    }
}
