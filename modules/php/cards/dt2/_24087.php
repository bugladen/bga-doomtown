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

class _24087 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24087';
        $this->Title = clienttranslate('Milt Clemons');
        $this->Gang = clienttranslate('Outlaws');
        $this->GangCode = 'outlaws';
        $this->GangLetter = 'o';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 87;
        $this->Quantity = 2;
        $this->Text = clienttranslate('Whenever Milt is given bounty, gain 1 ghost rock.');
        $this->Flavor = clienttranslate('"Yeah, we killed him, and I\'ll keep on killing any bandit or red sash I come across!" - Xiong "Wendy" Cheng');
        $this->Keywords = [];
        $this->Illustrator = 'Ikaan Studio';
        $this->Image = '24087.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 8;
        $this->Value = 'Spades8';
        $this->Cost = 6;
        $this->Bullets = 2;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
