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

use Bga\Games\doomtown\cards\Outfit;

class _24004 extends Outfit
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24004';
        $this->Title = clienttranslate('Morgan Regulators');
        $this->Gang = clienttranslate('Entrepreneurs');
        $this->GangCode = 'entrepreneurs';
        $this->GangLetter = 'e';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 4;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>If it is Sundown and there has not been a shootout this turn, each player\'s influence total at each location is limited to 5.</p>
<p><b>Noon, Boot:</b> Move your dude to the town square. If they have a Horse, unboot them.</p>');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'Mirco Paganessi';
        $this->Image = '24004.jpg';
        $this->Suit = null;
        $this->Rank = null;
        $this->Value = '';
        $this->Cost = null;
        $this->Production = 3;
        $this->Wealth = 19;

        $this->resetCard();
    }
}
