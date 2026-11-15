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

class _24122 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24122';
        $this->Title = clienttranslate('Cattle Market');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 122;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>If another Ranch is in play, this deed gets +1 control points.</p>
<p>Dudes at this deed get +3 value.</p>');
        $this->Flavor = clienttranslate('"I\'ll say one thing for Tombstone: at least I felt safe eating steak again." -Xiong "Wendy" Cheng');
        $this->Keywords = [
            clienttranslate('Private'),
            clienttranslate('Ranch'),
        ];
        $this->Illustrator = 'Brent Chumley';
        $this->Image = '24122.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 7;
        $this->Value = 'Diams7';
        $this->Cost = 3;
        $this->Control = 0;
        $this->Production = 2;

        $this->resetCard();
    }
}
