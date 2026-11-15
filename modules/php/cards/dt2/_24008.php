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

class _24008 extends Outfit
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24008';
        $this->Title = clienttranslate('The Spiritual Society');
        $this->Gang = clienttranslate('First Peoples');
        $this->GangCode = '1stpeoples';
        $this->GangLetter = '1';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 8;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>If you have the most or are tied for the most influence in town square at Nightfall, draw a card.</p>
<p><b>Noon, Boot:</b> Boot your dude to boot an opposing dude with less influence at the same location.</p>');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'Monztre Ink Studio';
        $this->Image = '24008.jpg';
        $this->Suit = null;
        $this->Rank = null;
        $this->Value = '';
        $this->Cost = null;
        $this->Production = 3;
        $this->Wealth = 19;

        $this->resetCard();
    }
}
