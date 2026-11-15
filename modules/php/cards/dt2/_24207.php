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

use Bga\Games\doomtown\cards\Spell;

class _24207 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24207';
        $this->Title = clienttranslate('Spirit Trail');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 207;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>This location is adjacent to each other location that has a Spirit Trail attached.</p>
<p><b>Noon Spirit 6, Boot:</b> Move your dude from this location <i>(without booting, and even if booted).</i></p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Spirit'),
            clienttranslate('Totem'),
        ];
        $this->Illustrator = 'Vlad Riccan';
        $this->Image = '24207.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 10;
        $this->Value = 'Hearts10';
        $this->Cost = 0;

        $this->resetCard();
    }
}
