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

class _24033 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24033';
        $this->Title = clienttranslate('Lane Healey');
        $this->Gang = clienttranslate('Entrepreneurs');
        $this->GangCode = 'entrepreneurs';
        $this->GangLetter = 'e';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 33;
        $this->Quantity = 2;
        $this->Text = clienttranslate('While Lane has a Horse, he gets +2 bullets and -1 upkeep.');
        $this->Flavor = clienttranslate('"Next time I see that rat Jonah Essex, I\'m gonna use the \'shoot first, talk later\' approach."');
        $this->Keywords = [];
        $this->Illustrator = 'Larry Wilson';
        $this->Image = '24033.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 8;
        $this->Value = 'Spades8';
        $this->Cost = 6;
        $this->Bullets = 1;
        $this->Influence = 3;
        $this->Upkeep = 2;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
