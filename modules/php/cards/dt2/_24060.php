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

class _24060 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24060';
        $this->Title = clienttranslate('Zachary Deloria');
        $this->Gang = clienttranslate('First Peoples');
        $this->GangCode = '1stpeoples';
        $this->GangLetter = '1';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 60;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>While in Town Square, Zachary gets +1 Influence.</p>
<p>If you are <img src="/web/bundles/dtdbbuilder/images/1stpeoples-20.png" title="First Peoples">, Zachary has a bullet bonus equal to the highest influence among your dudes at his location <i>(including himself).</i></p>');
        $this->Flavor = clienttranslate('"An erstwhile friend." -Enapay');
        $this->Keywords = [];
        $this->Illustrator = 'Biagio D\'Alessandro';
        $this->Image = '24060.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 9;
        $this->Value = 'Spades9';
        $this->Cost = 4;
        $this->Bullets = 0;
        $this->Influence = 0;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
