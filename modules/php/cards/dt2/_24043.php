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

class _24043 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24043';
        $this->Title = clienttranslate('Valeria Batten');
        $this->Gang = clienttranslate('Fearmongers');
        $this->GangCode = 'fearmongers';
        $this->GangLetter = 'f';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 43;
        $this->Quantity = 2;
        $this->Text = clienttranslate('Valeria can invent Mystical Gadgets using her Huckster skill <i>(as if it were Mad Scientist).</i>');
        $this->Flavor = clienttranslate('"In hindsight, I should have been suspicious of a circus that required my talents."');
        $this->Keywords = [
            clienttranslate('Huckster 1'),
        ];
        $this->Illustrator = 'Mirco Paganessi';
        $this->Image = '24043.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 4;
        $this->Value = 'Spades4';
        $this->Cost = 4;
        $this->Bullets = 0;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
