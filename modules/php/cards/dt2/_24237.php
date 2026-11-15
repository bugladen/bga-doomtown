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

use Bga\Games\doomtown\cards\Action;

class _24237 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24237';
        $this->Title = clienttranslate('Two Hundred Fifty Rounds');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 237;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout Tao Technique:</b> Reduce your casualties this round by one. <b>Combo</b> if you control this location.');
        $this->Flavor = clienttranslate('"It\'s cute that you\'re trying."');
        $this->Keywords = [
            clienttranslate('Technique'),
            clienttranslate('Tao of Bull Demon King'),
        ];
        $this->Illustrator = 'Biago D\'Alessandro';
        $this->Image = '24237.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 7;
        $this->Value = 'Clubs7';
        $this->Cost = 0;

        $this->resetCard();
    }
}
