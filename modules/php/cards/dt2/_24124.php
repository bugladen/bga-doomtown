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

class _24124 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24124';
        $this->Title = clienttranslate('Sherman Mortgage');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 124;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>When a shootout starts, boot this deed.</p>
<p>While unbooted, increase the cost of each other player\'s deeds by 1 for every four deeds that player owns (round down).</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Public'),
        ];
        $this->Illustrator = 'Biagio D\'Alessandro';
        $this->Image = '24124.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 7;
        $this->Value = 'Diams7';
        $this->Cost = 2;
        $this->Control = 1;
        $this->Production = 1;

        $this->resetCard();
    }
}
