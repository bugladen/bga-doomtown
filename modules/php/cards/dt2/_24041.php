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

class _24041 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24041';
        $this->Title = clienttranslate('Mongwau The Mighty');
        $this->Gang = clienttranslate('Fearmongers');
        $this->GangCode = 'fearmongers';
        $this->GangLetter = 'f';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 41;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout:</b> Discard a Hex from Mongwau to make him a stud.');
        $this->Flavor = clienttranslate('"Roll up, roll up and see the magical maneuvers of the mighty Mongwau of the Serpentine!... you ghost rock grubbing morons."');
        $this->Keywords = [
            clienttranslate('Huckster 1'),
        ];
        $this->Illustrator = 'Abrar Ajmal';
        $this->Image = '24041.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 3;
        $this->Value = 'Spades3';
        $this->Cost = 4;
        $this->Bullets = 3;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
