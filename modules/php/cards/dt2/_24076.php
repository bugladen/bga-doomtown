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

class _24076 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24076';
        $this->Title = clienttranslate('Hattie DeLorre');
        $this->Gang = clienttranslate('Law Dogs');
        $this->GangCode = 'lawdogs';
        $this->GangLetter = 'l';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 76;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout:</b> Give one opposing wanted dude -3 bullets.');
        $this->Flavor = clienttranslate('"Murdered on the streets of Tombstone by my old gang. I\'ll help Deputy Dos Santos avenge here and do my best to put things right." -Maria Kingsford');
        $this->Keywords = [
            clienttranslate('Deputy'),
        ];
        $this->Illustrator = 'Ramon PUassa Jr.';
        $this->Image = '24076.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 12;
        $this->Value = 'Spades12';
        $this->Cost = 4;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
