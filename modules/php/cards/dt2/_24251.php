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

class _24251 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24251';
        $this->Title = clienttranslate('Outgunned');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 251;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Resolution:</b> If your posse has higher total bullets than the opposing posse, boot your shooter to increase your hand rank by 2.');
        $this->Flavor = clienttranslate('"We\'re going to need better gunmen if we\'re going to stand up for the workers here." - Randall');
        $this->Keywords = [];
        $this->Illustrator = 'Brent Chumley';
        $this->Image = '24251.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 11;
        $this->Value = 'Clubs11';
        $this->Cost = 0;

        $this->resetCard();
    }
}
