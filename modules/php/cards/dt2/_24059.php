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

class _24059 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24059';
        $this->Title = clienttranslate('Francisco Rosales');
        $this->Gang = clienttranslate('First Peoples');
        $this->GangCode = '1stpeoples';
        $this->GangLetter = '1';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 59;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon Job, Boot:</b> Mark the town square. If successful, attach a Sidekick or Horse from your discard pile to one of your dudes, reducing its cost by 2 <i>(this occurs after dudes have returned home, and a Gadget still needs to be invented).</i>');
        $this->Flavor = clienttranslate('"I have never met another to whom nature\'s flock is so attracted."');
        $this->Keywords = [];
        $this->Illustrator = 'Monztre Ink Studio';
        $this->Image = '24059.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 8;
        $this->Value = 'Spades8';
        $this->Cost = 5;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
