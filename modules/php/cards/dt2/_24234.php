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

class _24234 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24234';
        $this->Title = clienttranslate('Comin\' Up Roses');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 234;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p><b>Resolution:</b> Choose a card in your draw hand with no duplicate value in that hand. Change the card to the suit of your choice.</p>
<p><b>Cheatin\' Resolution:</b> Change one or two cards in your draw hand to the suit and value of your choice. Their new values cannot match another value in that hand. For the rest of the shootout, while your hand contains a legal flush or straight, you have +2 hand rank.</p>');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'Riccardo Rullo';
        $this->Image = '24234.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 7;
        $this->Value = 'Clubs7';
        $this->Cost = 0;

        $this->resetCard();
    }
}
