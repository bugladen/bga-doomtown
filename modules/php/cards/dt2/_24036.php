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

class _24036 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24036';
        $this->Title = clienttranslate('Buckin\' Billy Ballard');
        $this->Gang = clienttranslate('Entrepreneurs');
        $this->GangCode = 'entrepreneurs';
        $this->GangLetter = 'e';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 36;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>While Billy has a Horse, he gets +1 bullets and +1 influence.</p>
<p><b>Noon/Shootout:</b> Boot Billy\'s Horse to draw a card. You may boot a dude at this location.</p>');
        $this->Flavor = clienttranslate('"Swear he\'ll hurt his steed in a stunt, but he hasn\'t yet." - Irving Patterson');
        $this->Keywords = [];
        $this->Illustrator = 'Ambrose H. Hoilman';
        $this->Image = '24036.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 11;
        $this->Value = 'Spades11';
        $this->Cost = 6;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
