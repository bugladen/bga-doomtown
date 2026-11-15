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

class _24048 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24048';
        $this->Title = clienttranslate('Avie Cline');
        $this->Gang = clienttranslate('Fearmongers');
        $this->GangCode = 'fearmongers';
        $this->GangLetter = 'f';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 48;
        $this->Quantity = 2;
        $this->Text = clienttranslate('');
        $this->Flavor = clienttranslate('"With Hawley and Adler vanquished, The Fourth Ring folded. I struck like a snake in the grass, my patience finally rewarded. This is my show now, The Serpentine Syndicate!"');
        $this->Keywords = [
            clienttranslate('Harrowed'),
            clienttranslate('Huckster 0'),
        ];
        $this->Illustrator = 'Carmen Sinek';
        $this->Image = '24048.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 10;
        $this->Value = 'Spades10';
        $this->Cost = 3;
        $this->Bullets = 0;
        $this->Influence = 2;
        $this->Upkeep = 2;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
