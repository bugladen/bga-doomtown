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

class _24101 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24101';
        $this->Title = clienttranslate('Clint Ramsey');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 101;
        $this->Quantity = 2;
        $this->Text = clienttranslate('');
        $this->Flavor = clienttranslate('"I\'ve only got one good eye, but I still shoot straighter than most folks around these parts. Here, lemme show ya."');
        $this->Keywords = [];
        $this->Illustrator = 'Cristian Chihaia';
        $this->Image = '24101.jpg';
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
