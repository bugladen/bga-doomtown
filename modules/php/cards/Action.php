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
 * Action card type (noon / shootout / react plays from hand).
 * Concrete actions set printed values in their constructors.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards;

abstract class Action extends Card
{
    public function __construct()
    {
        parent::__construct();

        $this->Type = clienttranslate('Action');
        $this->TypeCode = 'action';
    }
}
