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

class _24052 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24052';
        $this->Title = clienttranslate('Alexander Sequoia');
        $this->Gang = clienttranslate('First Peoples');
        $this->GangCode = '1stpeoples';
        $this->GangLetter = '1';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 52;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>While Alexander is in town square, you may discard an additional card at Nightfall.</p>
<p><b>Noon:</b> If Alexander is in town square, unboot Alexander.</p>');
        $this->Flavor = clienttranslate('"A man of bearing and influence, whomever he stands among." -Marcia Ridge');
        $this->Keywords = [];
        $this->Illustrator = 'David Su';
        $this->Image = '24052.jpg';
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
