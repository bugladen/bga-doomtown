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

class _24096 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24096';
        $this->Title = clienttranslate('Wilber Crowley');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 96;
        $this->Quantity = 2;
        $this->Text = clienttranslate('');
        $this->Flavor = clienttranslate('"Election Day was a massacre that took both mayoral candidates. Wilber didn\'t have the foresight to step aside. Tragic" -Nicodemus Whateley');
        $this->Keywords = [
            clienttranslate('Huckster 1'),
        ];
        $this->Illustrator = 'Ikaan Studios & Cristian Chihaia';
        $this->Image = '24096.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 6;
        $this->Value = 'Spades6';
        $this->Cost = 5;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
