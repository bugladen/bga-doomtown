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

class _24210 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24210';
        $this->Title = clienttranslate('Fire of Nanahbozho');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 210;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>Can only attach to a deed. This deed gains Holy Ground.</p>
<p>Shamans get +2 Shaman while at a deed with one or more of this Totem.</p>
<p><b>Noon/Shootout Spirit 10, Boot:</b> Unboot a dude at a nearby deed. If that dude is at this deed, make another play.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Spirit'),
            clienttranslate('Totem'),
        ];
        $this->Illustrator = 'Brittany Pezzillo';
        $this->Image = '24210.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 13;
        $this->Value = 'Hearts13';
        $this->Cost = 0;

        $this->resetCard();
    }
}
