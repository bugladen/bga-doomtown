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

class _24131 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24131';
        $this->Title = clienttranslate('Baird\'s Build & Loan');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 131;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Controller Noon, Boot:</b> Play a deed, reducing its cost by 2.');
        $this->Flavor = clienttranslate('"Just ask Mr. Healey, you don\'t want be in Baird\'s debt. There\'s something off about that man." -Larry "Sevens" Swift');
        $this->Keywords = [
            clienttranslate('Private'),
        ];
        $this->Illustrator = 'Johnny Morrow';
        $this->Image = '24131.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 10;
        $this->Value = 'Diams10';
        $this->Cost = 3;
        $this->Control = 1;
        $this->Production = 1;

        $this->resetCard();
    }
}
