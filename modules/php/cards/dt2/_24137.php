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

class _24137 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24137';
        $this->Title = clienttranslate('Cliff\'s #4 Saloon');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 137;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Controller Noon, Boot:</b> Your dude at a nearby location you control becomes a stud.');
        $this->Flavor = clienttranslate('"When the plague hit, some folks thought a bottle from Cliff\'s would surely cure them. Fools." -Erik Samson');
        $this->Keywords = [
            clienttranslate('Public'),
            clienttranslate('Saloon'),
        ];
        $this->Illustrator = 'Ambrose H. Hoilman';
        $this->Image = '24137.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 12;
        $this->Value = 'Diams12';
        $this->Cost = 2;
        $this->Control = 1;
        $this->Production = 1;

        $this->resetCard();
    }
}
