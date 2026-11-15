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

class _24108 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24108';
        $this->Title = clienttranslate('New Town Hall');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 108;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p><b>Controller Noon, Boot:</b> Add a permanent control point to this deed.</p>
<p><b>Controller Noon, Boot:</b> Remove all control points from this deed.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Public'),
            clienttranslate('Government'),
        ];
        $this->Illustrator = 'Delfino Falciani';
        $this->Image = '24108.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 2;
        $this->Value = 'Diams2';
        $this->Cost = 3;
        $this->Control = 0;
        $this->Production = 1;

        $this->resetCard();
    }
}
