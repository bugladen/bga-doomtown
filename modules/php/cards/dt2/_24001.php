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

class _24001 extends Outfit
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24001';
        $this->Title = clienttranslate('108 Gracious Gifts');
        $this->Gang = clienttranslate('Anarchists');
        $this->GangCode = 'anarchists';
        $this->GangLetter = 'a';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 1;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>While you have equal or less ghost rock than each other player, you may discard an extra card at Nightfall.</p>
<p><b>Noon, Pay 2 Ghost Rock, Boot:</b>Unboot your dude.</p>');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'Sabrina Pugnale';
        $this->Image = '24001.jpg';
        $this->Suit = null;
        $this->Rank = null;
        $this->Value = '';
        $this->Cost = null;
        $this->Production = 3;
        $this->Wealth = 19;

        $this->resetCard();
    }
}
