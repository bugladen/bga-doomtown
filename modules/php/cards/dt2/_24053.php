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

class _24053 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24053';
        $this->Title = clienttranslate('Mazatl');
        $this->Gang = clienttranslate('First Peoples');
        $this->GangCode = '1stpeoples';
        $this->GangLetter = '1';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 53;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon:</b> Move Mazatl to a Totem\'s location.');
        $this->Flavor = clienttranslate('"He\'s a master of totems sent by the Eagle Wardens to assist with our needs." -Eagle Woman That All Look At');
        $this->Keywords = [
            clienttranslate('Shaman 0'),
        ];
        $this->Illustrator = 'David Hueso';
        $this->Image = '24053.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 3;
        $this->Value = 'Spades3';
        $this->Cost = 3;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
