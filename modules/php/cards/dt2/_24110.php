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

use Bga\Games\doomtown\cards\Deed;

class _24110 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24110';
        $this->Title = clienttranslate('Hustings');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 110;
        $this->Quantity = 2;
        $this->Text = clienttranslate('All dudes not controlled by this deed\'s controller have -1 influence while booted at home.');
        $this->Flavor = clienttranslate('"Remember boys: vote early, and vote often." -E.B. Farnum');
        $this->Keywords = [
            clienttranslate('Public'),
            clienttranslate('Government'),
        ];
        $this->Illustrator = 'David Hovey';
        $this->Image = '24110.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 3;
        $this->Value = 'Diams3';
        $this->Cost = 4;
        $this->Control = 1;
        $this->Production = 2;

        $this->resetCard();
    }
}
