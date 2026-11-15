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

class _24075 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24075';
        $this->Title = clienttranslate('Deborah West (Exp.1)');
        $this->Gang = clienttranslate('Law Dogs');
        $this->GangCode = 'lawdogs';
        $this->GangLetter = 'l';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 75;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout:</b> Boot Deborah\'s attached Miracle or Melee Weapon to give an opposing dude one bounty.');
        $this->Flavor = clienttranslate('"Don\'t worry, Abram. I\'ll carry on the good Lord\'s work in your name."');
        $this->Keywords = [
            clienttranslate('Experienced 1'),
            clienttranslate('Deputy'),
            clienttranslate('Blessed 0'),
        ];
        $this->Illustrator = 'Javier Araujo';
        $this->Image = '24075.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 11;
        $this->Value = 'Spades11';
        $this->Cost = 5;
        $this->Bullets = 2;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
