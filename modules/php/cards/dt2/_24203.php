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

use Bga\Games\doomtown\cards\Spell;

class _24203 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24203';
        $this->Title = clienttranslate('Mother Bear\'s Rage');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 203;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon Spirit 5, Boot:</b> A 2-stud Gunslinger enters play at this location or an adjacent deed and calls out a dude.');
        $this->Flavor = clienttranslate('"Woe betide those who violate the Treaty and our lands." -Eagle Woman');
        $this->Keywords = [
            clienttranslate('Spirit'),
            clienttranslate('Totem'),
        ];
        $this->Illustrator = 'Ikaan Studio';
        $this->Image = '24203.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 5;
        $this->Value = 'Hearts5';
        $this->Cost = 1;

        $this->resetCard();
    }
}
