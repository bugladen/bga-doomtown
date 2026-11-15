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

class _24099 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24099';
        $this->Title = clienttranslate('Ezrael Jones');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 99;
        $this->Quantity = 2;
        $this->Text = clienttranslate('');
        $this->Flavor = clienttranslate('"Padre Ernesto de Diaz and the Order of St. George took me in, and set me on a path that\'s led me to saving souls in Deadwood. It should come as no surprise that shepherd could really use a gun to guard his flock around these parts."');
        $this->Keywords = [
            clienttranslate('Blessed 1'),
        ];
        $this->Illustrator = 'Aaron Riley';
        $this->Image = '24099.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 9;
        $this->Value = 'Spades9';
        $this->Cost = 5;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
