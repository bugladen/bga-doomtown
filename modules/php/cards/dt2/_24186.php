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

class _24186 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24186';
        $this->Title = clienttranslate('Phantasm');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 186;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p><b>Noon Hex 9, Boot:</b> Move an opposing unbooted dude at a nearby location to a location adjacent to them <i>(without booting).</i></p>
<p><b>Noon Hex 12, Boot:</b> Move another player\'s booted dude at this location to an adjacent location.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Hex'),
        ];
        $this->Illustrator = 'Ramon Puasa Jr.';
        $this->Image = '24186.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 9;
        $this->Value = 'Hearts9';
        $this->Cost = 1;

        $this->resetCard();
    }
}
