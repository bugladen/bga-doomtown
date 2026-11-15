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

class _24206 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24206';
        $this->Title = clienttranslate('Red Horse\'s Tail');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 206;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p><b>Noon Spirit X, Boot:</b> X is the value of a dude at this location. Boot that dude.</p>
<p><b>Shootout Spirit X, Boot:</b> X is the grit of an opposing dude. Send that dude home booted.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Spirit'),
            clienttranslate('Totem'),
        ];
        $this->Illustrator = 'Riccardo Rullo';
        $this->Image = '24206.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 9;
        $this->Value = 'Hearts9';
        $this->Cost = 1;

        $this->resetCard();
    }
}
