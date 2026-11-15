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

class _24080 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24080';
        $this->Title = clienttranslate('Maria Kingsford');
        $this->Gang = clienttranslate('Outlaws');
        $this->GangCode = 'outlaws';
        $this->GangLetter = 'o';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 80;
        $this->Quantity = 2;
        $this->Text = clienttranslate('While in a shootout, add Maria\'s bounty to each Huckster skill check she makes.');
        $this->Flavor = clienttranslate('"She used to run with the Sloane Gang. Who better than an outlaw to help us root out the last of the Cowboys?" -Elijah Clay');
        $this->Keywords = [
            clienttranslate('Huckster 0'),
        ];
        $this->Illustrator = 'Riccardo Rullo';
        $this->Image = '24080.jpg';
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
