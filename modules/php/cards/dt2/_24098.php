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

class _24098 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24098';
        $this->Title = clienttranslate('El Anónimo');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 98;
        $this->Quantity = 2;
        $this->Text = clienttranslate('');
        $this->Flavor = clienttranslate('"Don\'t speak much and folks will come up with the most outlandish stories to fill the silence. Some say he\'s a hired gun that\'ll go after the worst murderers out there. Me? I think he\'s just a cold-blooded murderer. -Laura Banks');
        $this->Keywords = [];
        $this->Illustrator = 'Von Caberte';
        $this->Image = '24098.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 8;
        $this->Value = 'Spades8';
        $this->Cost = 1;
        $this->Bullets = 2;
        $this->Influence = 2;
        $this->Upkeep = 6;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
