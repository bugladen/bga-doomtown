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

class _24142 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24142';
        $this->Title = clienttranslate('The Whateley Estate');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 142;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p><b>Owner React, Boot:</b> After a dude moves to this location, boot them.</p>
<p><b>Controller Noon, Boot:</b> Put a non-dude card from your Boot Hill into your discard pile.</p>');
        $this->Flavor = clienttranslate('"The Caretaker is maintaining it until I return." -Nicodemus Whateley');
        $this->Keywords = [
            clienttranslate('Private'),
        ];
        $this->Illustrator = 'Miguel Coronado';
        $this->Image = '24142.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 13;
        $this->Value = 'Diams13';
        $this->Cost = 4;
        $this->Control = 2;
        $this->Production = 0;

        $this->resetCard();
    }
}
