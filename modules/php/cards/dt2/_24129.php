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

class _24129 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24129';
        $this->Title = clienttranslate('Old Marge\'s Manor');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 129;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>During shootouts, the controller can use ghost rock on this deed to pay for action cards and Gadget abilities.</p>
<p><b>Controller React, Boot:</b> Before making a play, move all ghost rock <i>(not bounty)</i> from a card you control to this deed.</p>
<p><b>Controller Noon, Boot:</b> Place 1 ghost rock on this deed.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Private'),
        ];
        $this->Illustrator = 'Jose I. Vega';
        $this->Image = '24129.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 9;
        $this->Value = 'Diams9';
        $this->Cost = 2;
        $this->Control = 1;
        $this->Production = 1;

        $this->resetCard();
    }
}
