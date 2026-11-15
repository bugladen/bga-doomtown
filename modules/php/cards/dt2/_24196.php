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

class _24196 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24196';
        $this->Title = clienttranslate('Shield of Faith');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 196;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout Miracle 7, Boot:</b> Except for Cheatin\' Resolutions, player\'s card effects cannot ace or discard dudes owned by another player. Reduce your casualties this round by 1.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Miracle'),
        ];
        $this->Illustrator = 'Mirco Paganessi';
        $this->Image = '24196.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 7;
        $this->Value = 'Hearts7';
        $this->Cost = 1;

        $this->resetCard();
    }
}
