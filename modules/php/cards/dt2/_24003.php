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

class _24003 extends Outfit
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24003';
        $this->Title = clienttranslate('Farnum\'s Consortium');
        $this->Gang = clienttranslate('Entrepreneurs');
        $this->GangCode = 'entrepreneurs';
        $this->GangLetter = 'e';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 3;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>In-town deeds you own with one or more of your dudes present get +1 production.</p>
<p><b>Noon, boot:</b> If you have fewer cards in hand than each opponent, pay 2 ghost rock to draw a card.</p>');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'Ikaan Studio';
        $this->Image = '24003.jpg';
        $this->Suit = null;
        $this->Rank = null;
        $this->Value = '';
        $this->Cost = null;
        $this->Production = 3;
        $this->Wealth = 18;

        $this->resetCard();
    }
}
