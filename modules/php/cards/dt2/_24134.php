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

use Bga\Games\doomtown\cards\Deed;

class _24134 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24134';
        $this->Title = clienttranslate('California Tax Office');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 134;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>This deed enters play booted.</p>
<p><b>Controller Noon, Boot:</b> Target another player\'s dude. That dude\'s owner either pays their upkeep or discards them. Reduce their upkeep to 0 until after the next Upkeep.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Private'),
            clienttranslate('Government'),
        ];
        $this->Illustrator = 'David Hueso';
        $this->Image = '24134.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 11;
        $this->Value = 'Diams11';
        $this->Cost = 2;
        $this->Control = 1;
        $this->Production = 1;

        $this->resetCard();
    }
}
