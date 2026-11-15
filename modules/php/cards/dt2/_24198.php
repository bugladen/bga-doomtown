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

class _24198 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24198';
        $this->Title = clienttranslate('Walk The Path');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 198;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p><b>Noon Miracle 6, Boot:</b> Move your other dude to this Blessed\'s location <i>(from any location, without booting.)</i></p>
<p><b>Shootout Miracle 7, Boot:</b> One of your dudes joins this dude\'s posse <i>(moving if necessary)</i>. Unboot that dude.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Miracle'),
        ];
        $this->Illustrator = 'Stephen Najarian';
        $this->Image = '24198.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 10;
        $this->Value = 'Hearts10';
        $this->Cost = 0;

        $this->resetCard();
    }
}
