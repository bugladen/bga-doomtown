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

class _24185 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24185';
        $this->Title = clienttranslate('Paralysis Mark');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 185;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon Hex, Boot:</b> Boot a dude with value X at this location.');
        $this->Flavor = clienttranslate('"Spectral coils, hold the sacrifice tight. It\'s feeding time, my children!" -Ursula, the Worm Queen');
        $this->Keywords = [
            clienttranslate('Hex'),
        ];
        $this->Illustrator = 'Ikaan Studios & Cristian Chihaia';
        $this->Image = '24185.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 8;
        $this->Value = 'Hearts8';
        $this->Cost = 1;

        $this->resetCard();
    }
}
