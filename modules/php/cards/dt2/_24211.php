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

use Bga\Games\doomtown\cards\Action;

class _24211 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24211';
        $this->Title = clienttranslate('Establishin\' Who\'s in Charge');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 211;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon Job:</b> Mark an in-town deed. If successful, give the deed 1 permanent control point.');
        $this->Flavor = clienttranslate('"You might have a little piece of paper from the Sioux that says you can mine here, but my friends with the guns here say this claim belongs to us." - Frank Bryant');
        $this->Keywords = [];
        $this->Illustrator = 'Larry Wilson';
        $this->Image = '24211.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 1;
        $this->Value = 'Clubs1';
        $this->Cost = 1;

        $this->resetCard();
    }
}
