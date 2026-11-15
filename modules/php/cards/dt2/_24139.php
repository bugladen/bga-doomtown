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

class _24139 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24139';
        $this->Title = clienttranslate('Silent Sigil');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 139;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>The number of cards you can discard during Nightfall is reduced by one.</p>
<p><b>Controller React:</b> After you refill your hand during Nightfall, draw a card.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Private'),
            clienttranslate('Holy Ground'),
        ];
        $this->Illustrator = 'Jeff Brown';
        $this->Image = '24139.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 12;
        $this->Value = 'Diams12';
        $this->Cost = 3;
        $this->Control = 1;
        $this->Production = 2;

        $this->resetCard();
    }
}
