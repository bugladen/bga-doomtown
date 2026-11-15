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

class _24014 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24014';
        $this->Title = clienttranslate('Randall');
        $this->Gang = clienttranslate('Anarchists');
        $this->GangCode = 'anarchists';
        $this->GangLetter = 'a';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 14;
        $this->Quantity = 2;
        $this->Text = clienttranslate('While you have dudes at three or more different in-town locations, your maximum hand size is increased by one.');
        $this->Flavor = clienttranslate('"Now go forth and spread the legend of The People\'s Bandit! Inspire the townsfolk, so that they might know: they are not forgotten."');
        $this->Keywords = [];
        $this->Illustrator = 'Biagio D\'Alessandro';
        $this->Image = '24014.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 2;
        $this->Value = 'Spades2';
        $this->Cost = 4;
        $this->Bullets = 0;
        $this->Influence = 2;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
