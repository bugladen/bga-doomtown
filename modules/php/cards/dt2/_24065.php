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

class _24065 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24065';
        $this->Title = clienttranslate('Laura Banks');
        $this->Gang = clienttranslate('Law Dogs');
        $this->GangCode = 'lawdogs';
        $this->GangLetter = 'l';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 65;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout:</b> Give 1 bounty to or remove 1 bounty from a dude in this shootout.');
        $this->Flavor = clienttranslate('"Some new warrants for you, Mr. Bullock, and there\'s a US Marshall Reeves waiting in your office."');
        $this->Keywords = [];
        $this->Illustrator = 'Dan Frazier';
        $this->Image = '24065.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 1;
        $this->Value = 'Spades1';
        $this->Cost = 4;
        $this->Bullets = 0;
        $this->Influence = 2;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
