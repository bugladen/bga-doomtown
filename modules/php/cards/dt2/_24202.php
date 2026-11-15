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

class _24202 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24202';
        $this->Title = clienttranslate('Strength of the Ancestors');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 202;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon Spirit 5, Boot:</b> This dude gets +3 bullets, becomes a stud, and other players\' card effects cannot boot them or send them home booted. These effects end if this dude leaves this location <i>(or at the end of the turn.)</i>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Spirit'),
        ];
        $this->Illustrator = 'Riccardo Rullo';
        $this->Image = '24202.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 4;
        $this->Value = 'Hearts4';
        $this->Cost = 0;

        $this->resetCard();
    }
}
