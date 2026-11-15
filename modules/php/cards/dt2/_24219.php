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

class _24219 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24219';
        $this->Title = clienttranslate('Raking Dragons');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 219;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout Tao Technique:</b> Boot a dude and give them -2 value. <b>Combo</b> if that dude has lower value than this dude.');
        $this->Flavor = clienttranslate('"A rake with more than 9 teeth." - Yunxu Jiang');
        $this->Keywords = [
            clienttranslate('Technique'),
            clienttranslate('Tao of Zhu Bajie'),
        ];
        $this->Illustrator = 'Riccardo Rullo';
        $this->Image = '24219.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 3;
        $this->Value = 'Clubs3';
        $this->Cost = 0;

        $this->resetCard();
    }
}
