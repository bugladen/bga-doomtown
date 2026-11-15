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

class _24233 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24233';
        $this->Title = clienttranslate('Technological Exhibition');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 233;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon Job:</b> Mark an in-town location. Your leader must have Mad Scientist. If successful, your leader invents a Gadget in your hand or discard pile without booting, reducing its cost and difficulty by 5. If you marked the town square, give the Gadget +1 control points permanently.');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'Grzegorz Bobrowski';
        $this->Image = '24233.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 6;
        $this->Value = 'Clubs6';
        $this->Cost = 0;

        $this->resetCard();
    }
}
