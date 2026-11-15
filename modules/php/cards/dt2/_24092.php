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

use Bga\Games\doomtown\cards\Dude;

class _24092 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24092';
        $this->Title = clienttranslate('Rob Wilby');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 92;
        $this->Quantity = 2;
        $this->Text = clienttranslate('');
        $this->Flavor = clienttranslate('"I\'ve never seen anyone else catch a bullet while wandering in town square like old Wilby. He may have accidentally stopped an assassination or two just by being in the way of the shot, and he\'s somehow still breathing. Not sure if he\'s blessed or cursed..." -Walter Jameson');
        $this->Keywords = [];
        $this->Illustrator = 'William O\'Connor';
        $this->Image = '24092.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 2;
        $this->Value = 'Spades2';
        $this->Cost = 1;
        $this->Bullets = 1;
        $this->Influence = 0;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
