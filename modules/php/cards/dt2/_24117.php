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

class _24117 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24117';
        $this->Title = clienttranslate('Long Strides Ranch');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 117;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>While you control at least two Horses, this deed gets +2 production.</p>
<p><b>Controller Noon, Boot:</b> Attach a Horse from your hand to your dude, reducing its cost by 2 <i>(a Gadget still needs to be invented.)</i></p>');
        $this->Flavor = clienttranslate('"Keep Diego\'s feed away from my herds. It ain\'t normal." -Jon Longstride');
        $this->Keywords = [
            clienttranslate('Private'),
            clienttranslate('Ranch'),
            clienttranslate('Out of Town'),
        ];
        $this->Illustrator = 'Kamila Szutenberg';
        $this->Image = '24117.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 5;
        $this->Value = 'Diams5';
        $this->Cost = 3;
        $this->Control = 0;
        $this->Production = 1;

        $this->resetCard();
    }
}
