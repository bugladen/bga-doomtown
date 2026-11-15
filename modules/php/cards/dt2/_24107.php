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

class _24107 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24107';
        $this->Title = clienttranslate('2nd Bank of Gomorra');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 107;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p><b>Controller Noon, Boot:</b> Place 2 ghost rock <i>(from the bank)</i> on this deed.</p>
<p><b>Controller Noon, Boot:</b> Take all ghost rock from this deed and add it to your stash.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Private'),
        ];
        $this->Illustrator = 'Teejay Ralph Villahermosa';
        $this->Image = '24107.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 2;
        $this->Value = 'Diams2';
        $this->Cost = 4;
        $this->Control = 2;
        $this->Production = 2;

        $this->resetCard();
    }
}
