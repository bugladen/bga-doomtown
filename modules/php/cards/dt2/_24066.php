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

class _24066 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24066';
        $this->Title = clienttranslate('Philip Swinford');
        $this->Gang = clienttranslate('Law Dogs');
        $this->GangCode = 'lawdogs';
        $this->GangLetter = 'l';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 66;
        $this->Quantity = 2;
        $this->Text = clienttranslate('Whenever an opponent reveals a cheatin\' hand and yours is legal, you may discard a card from your play hand to draw a card.');
        $this->Flavor = clienttranslate('"Gomorra tore him up and sent him to an early grave." -Clint Ramsey');
        $this->Keywords = [
            clienttranslate('Deputy'),
        ];
        $this->Illustrator = 'Larry Wilson';
        $this->Image = '24066.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 2;
        $this->Value = 'Spades2';
        $this->Cost = 3;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
