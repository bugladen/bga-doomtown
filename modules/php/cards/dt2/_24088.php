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

class _24088 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24088';
        $this->Title = clienttranslate('José Morales');
        $this->Gang = clienttranslate('Outlaws');
        $this->GangCode = 'outlaws';
        $this->GangLetter = 'o';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 88;
        $this->Quantity = 2;
        $this->Text = clienttranslate('While in a shootout, José gains a bonus to his Huckster skill equal to his bullets.');
        $this->Flavor = clienttranslate('"Jonah may have surpassed him in skill, but José is still brighter and warmer than Jonah ever was or will be." - Pancho Castillo');
        $this->Keywords = [
            clienttranslate('Huckster 0'),
        ];
        $this->Illustrator = 'David Hovey';
        $this->Image = '24088.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 10;
        $this->Value = 'Spades10';
        $this->Cost = 5;
        $this->Bullets = 3;
        $this->Influence = 2;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
