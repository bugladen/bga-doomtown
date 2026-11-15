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

use Bga\Games\doomtown\cards\Dude;

class _24038 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24038';
        $this->Title = clienttranslate('E.B. Farnum');
        $this->Gang = clienttranslate('Entrepreneurs');
        $this->GangCode = 'entrepreneurs';
        $this->GangLetter = 'e';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 38;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>If you are <img src="/web/bundles/dtdbbuilder/images/entrepreneurs-20.png" title="Entrepreneurs">, you may boot any number of your dudes to reduce the cost to play Farnum by the total influence of the dudes booted.</p>
<p><b>Noon:</b> Give a dude at this location -1 influence.</p>');
        $this->Flavor = clienttranslate('"We built this town from nothing. No one will take it from us."');
        $this->Keywords = [];
        $this->Illustrator = 'Wayne Miller';
        $this->Image = '24038.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 13;
        $this->Value = 'Spades13';
        $this->Cost = 10;
        $this->Bullets = 1;
        $this->Influence = 4;
        $this->Upkeep = 3;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
