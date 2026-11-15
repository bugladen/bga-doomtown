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

class _24132 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24132';
        $this->Title = clienttranslate('Carter\'s Bounties');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 132;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Controller Shootout, Boot:</b> Your dude joins your posse <i>(from any location).</i>');
        $this->Flavor = clienttranslate('"I\'m sorry, but it definitely said you had to bring them in alive and breathing. Harrowed ain\'t quite that." -Carter Richardson');
        $this->Keywords = [
            clienttranslate('Private'),
        ];
        $this->Illustrator = 'Brian Caleffi';
        $this->Image = '24132.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 10;
        $this->Value = 'Diams10';
        $this->Cost = 2;
        $this->Control = 1;
        $this->Production = 1;

        $this->resetCard();
    }
}
