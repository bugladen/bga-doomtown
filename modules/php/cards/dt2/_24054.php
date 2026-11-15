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

class _24054 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24054';
        $this->Title = clienttranslate('Marcia Ridge');
        $this->Gang = clienttranslate('First Peoples');
        $this->GangCode = '1stpeoples';
        $this->GangLetter = '1';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 54;
        $this->Quantity = 2;
        $this->Text = clienttranslate('While Marcia is at the town square and you have more influence there than each other player, you may use abilities on adjacent deeds as if you controlled them and Marcia were at that location.');
        $this->Flavor = clienttranslate('"She remains in Gomorra as an ambassador for the Wardens." -Black Elk');
        $this->Keywords = [];
        $this->Illustrator = 'Riccardo Rullo';
        $this->Image = '24054.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 4;
        $this->Value = 'Spades4';
        $this->Cost = 2;
        $this->Bullets = 0;
        $this->Influence = 2;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
