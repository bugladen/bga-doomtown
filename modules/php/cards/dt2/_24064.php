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

class _24064 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24064';
        $this->Title = clienttranslate('Eagle Woman That All Look At');
        $this->Gang = clienttranslate('First Peoples');
        $this->GangCode = '1stpeoples';
        $this->GangLetter = '1';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 64;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>If you are <img src="/web/bundles/dtdbbuilder/images/1stpeoples-20.png" title="First Peoples">, reduce the cost to play Eagle Woman by the influence of one of your dudes, and she may enter play at that dude\'s location.</p>
<p>Your shamans gain, "<b>Noon/Shootout:</b> Boot a Spirit at this location to move Eagle Woman here. If this is a shootout, she joins your posse. You may boot a dude at this location."</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Shaman 2'),
        ];
        $this->Illustrator = 'Greg Bobrowski';
        $this->Image = '24064.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 13;
        $this->Value = 'Spades13';
        $this->Cost = 8;
        $this->Bullets = 3;
        $this->Influence = 3;
        $this->Upkeep = 2;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
