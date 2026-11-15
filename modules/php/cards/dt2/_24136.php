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

use Bga\Games\doomtown\cards\Deed;

class _24136 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24136';
        $this->Title = clienttranslate('Huntsmen\'s Society');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 136;
        $this->Quantity = 2;
        $this->Text = clienttranslate('The controller\'s dudes at nearby locations with a value of 10 or higher get -1 upkeep.');
        $this->Flavor = clienttranslate('"Abominations are all over the west. Trick is to get folks to gear up and treat it as more than a hunting opportunity." -Lacy O\'Malley');
        $this->Keywords = [
            clienttranslate('Private'),
        ];
        $this->Illustrator = 'Mirco Paganessi';
        $this->Image = '24136.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 11;
        $this->Value = 'Diams11';
        $this->Cost = 3;
        $this->Control = 1;
        $this->Production = 1;

        $this->resetCard();
    }
}
