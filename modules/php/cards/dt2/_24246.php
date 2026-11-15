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

class _24246 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24246';
        $this->Title = clienttranslate('Recruitment Drive');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 246;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon Job:</b> Mark the town square. If successful, put a dude or deed into play from your discard pile, reducing its cost by 5 ghost rock.');
        $this->Flavor = clienttranslate('"We\'re looking for good people to help maintain order and mend relations here." - Eagle Woman');
        $this->Keywords = [];
        $this->Illustrator = 'David Hueso';
        $this->Image = '24246.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 10;
        $this->Value = 'Clubs10';
        $this->Cost = 1;

        $this->resetCard();
    }
}
