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

class _24031 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24031';
        $this->Title = clienttranslate('Nathan Shane');
        $this->Gang = clienttranslate('Entrepreneurs');
        $this->GangCode = 'entrepreneurs';
        $this->GangLetter = 'e';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 31;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout, Boot:</b> Look at a number of random cards in an opponent\'s hand up to Nathan\'s Bullets. You may discard one revealed action card.');
        $this->Flavor = clienttranslate('"I\'ve avenged both Graves and Wiles, but there\'s still plenty of outlaws to put in the dirt."');
        $this->Keywords = [];
        $this->Illustrator = 'Vlad Riccan';
        $this->Image = '24031.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 7;
        $this->Value = 'Spades7';
        $this->Cost = 4;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
