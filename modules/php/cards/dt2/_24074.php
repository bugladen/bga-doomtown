<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2;

use Bga\Games\doomtown\cards\Dude;

class _24074 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24074';
        $this->Title = clienttranslate('Clyde Owens');
        $this->Gang = clienttranslate('Law Dogs');
        $this->GangCode = 'lawdogs';
        $this->GangLetter = 'l';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 74;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon:</b> Clyde calls out a dude at his location. A wanted dude cannot refuse the callout.');
        $this->Flavor = clienttranslate('"Sheriff Burnett\'s fancy gizmos do a fine  job of detecting criminals, but he still needs someone like me to go and deal with them."');
        $this->Keywords = [];
        $this->Illustrator = 'Lucas Svedberg';
        $this->Image = '24074.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 10;
        $this->Value = 'Spades10';
        $this->Cost = 7;
        $this->Bullets = 3;
        $this->Influence = 2;
        $this->Upkeep = 2;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
