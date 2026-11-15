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

class _24070 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24070';
        $this->Title = clienttranslate('Erik Samson');
        $this->Gang = clienttranslate('Law Dogs');
        $this->GangCode = 'lawdogs';
        $this->GangLetter = 'l';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 70;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>While Erik has a Mystical goods, he gets +1 influence.</p>
<p>While Erik has a melee Weapon, he is a stud.</p>');
        $this->Flavor = clienttranslate('"I survived Ivor\'s horrors in Gomorra. God spared me to keep up the good fight."');
        $this->Keywords = [
            clienttranslate('Blessed 0'),
        ];
        $this->Illustrator = 'Brent Chumley';
        $this->Image = '24070.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 6;
        $this->Value = 'Spades6';
        $this->Cost = 3;
        $this->Bullets = 2;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
