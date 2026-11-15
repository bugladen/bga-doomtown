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

class _24140 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24140';
        $this->Title = clienttranslate('"Open Wound"');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 140;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>This deed is adjacent to all other Open Wounds.</p>
<p><b> Controller Noon Repeat:</b> Pay 1 ghost rock to move one of your dudes from this location to an adjacent location.</p>');
        $this->Flavor = clienttranslate('"Even the land will bleed sometimes." -Lydia Bear-Hands');
        $this->Keywords = [
            clienttranslate('Non-Unique'),
            clienttranslate('Public'),
        ];
        $this->Illustrator = 'Riccardo Rullo';
        $this->Image = '24140.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 13;
        $this->Value = 'Diams13';
        $this->Cost = 2;
        $this->Control = 1;
        $this->Production = 1;

        $this->resetCard();
    }
}
