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

class _24130 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24130';
        $this->Title = clienttranslate('Surveyor\'s Office');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 130;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>This deed is adjacent to all Out of Town Deeds.</p>
<p><b>Controller Noon, Boot:</b> Move your dude from this location to an adjacent location.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Private'),
        ];
        $this->Illustrator = 'Friedrich Hans';
        $this->Image = '24130.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 9;
        $this->Value = 'Diams9';
        $this->Cost = 3;
        $this->Control = 1;
        $this->Production = 2;

        $this->resetCard();
    }
}
