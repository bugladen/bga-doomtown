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

class _24035 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24035';
        $this->Title = clienttranslate('Maggie Harris');
        $this->Gang = clienttranslate('Entrepreneurs');
        $this->GangCode = 'entrepreneurs';
        $this->GangLetter = 'e';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 35;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon Job, Boot:</b> Mark another in-town location. If successful, attach a Horse from your discard to any of your dudes, reducing its cost by 1 (a Gadget still needs to be invented.)');
        $this->Flavor = clienttranslate('"Still wranglin\' out in the Maze somewhere. I miss her every day." - Jarrett Blake');
        $this->Keywords = [];
        $this->Illustrator = 'Mario Wibisono';
        $this->Image = '24035.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 10;
        $this->Value = 'Spades10';
        $this->Cost = 2;
        $this->Bullets = 2;
        $this->Influence = 0;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
