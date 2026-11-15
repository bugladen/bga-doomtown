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

class _24040 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24040';
        $this->Title = clienttranslate('Pagliaccio');
        $this->Gang = clienttranslate('Fearmongers');
        $this->GangCode = 'fearmongers';
        $this->GangLetter = 'f';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 40;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout, Boot:</b> One opposing dude gets -1 bullets and -1 value.');
        $this->Flavor = clienttranslate('"We are free of our strings and happy to serve in your new circus, Ms. Cline."');
        $this->Keywords = [
            clienttranslate('Abomination'),
            clienttranslate('Non-Unique'),
        ];
        $this->Illustrator = 'Miguel Coronado';
        $this->Image = '24040.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 2;
        $this->Value = 'Spades2';
        $this->Cost = 2;
        $this->Bullets = 1;
        $this->Influence = 0;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
