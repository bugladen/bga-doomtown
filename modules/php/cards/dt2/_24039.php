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

class _24039 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24039';
        $this->Title = clienttranslate('Landon Grimes');
        $this->Gang = clienttranslate('Fearmongers');
        $this->GangCode = 'fearmongers';
        $this->GangLetter = 'f';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 39;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout:</b> Your Abomination or Huckster joins Landon\'s posse.');
        $this->Flavor = clienttranslate('"Folks gone missing? Sorry, Deputy, I ain\'t seen or heard a thing"');
        $this->Keywords = [];
        $this->Illustrator = 'Garem';
        $this->Image = '24039.jpg';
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
