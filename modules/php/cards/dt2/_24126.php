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

class _24126 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24126';
        $this->Title = clienttranslate('The Gomorra Gazette');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 126;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Controller React, Boot:</b> After an opposing dude\'s bounty increases, gain ghost rock equal to their influence.');
        $this->Flavor = clienttranslate('"Sheriff Burnett\'s crime-predicting algorithms mean I can get tomorrow\'s headlines today!" -Andrea McCormick');
        $this->Keywords = [
            clienttranslate('Private'),
        ];
        $this->Illustrator = 'Charles Daugherty';
        $this->Image = '24126.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 8;
        $this->Value = 'Diams8';
        $this->Cost = 3;
        $this->Control = 1;
        $this->Production = 1;

        $this->resetCard();
    }
}
