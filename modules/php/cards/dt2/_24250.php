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

class _24250 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24250';
        $this->Title = clienttranslate('Meet the New Boss');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 250;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon Job:</b> Mark the town square. If successful, your leader gains 1 permanent control point. You may ace this card to give your successful leader a permanent +1 influence.');
        $this->Flavor = clienttranslate('"Time to remind the town of all the good I\'ve done for them." - E.B.Farnum');
        $this->Keywords = [];
        $this->Illustrator = 'Monztre Ink Studios';
        $this->Image = '24250.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 11;
        $this->Value = 'Clubs11';
        $this->Cost = 1;

        $this->resetCard();
    }
}
