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

class _24256 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24256';
        $this->Title = clienttranslate('Nightmare at Noon');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 256;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout:</b> Give each dude in one posse -1 bullets. Each dude in the shootout with 0 or 1 bullets becomes draw.');
        $this->Flavor = clienttranslate('"Not enough bullets to go around." - Xiong "Wendy" Cheng');
        $this->Keywords = [
            clienttranslate('Headline'),
        ];
        $this->Illustrator = 'Gabriel Blain';
        $this->Image = '24256.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 13;
        $this->Value = 'Clubs13';
        $this->Cost = 0;

        $this->resetCard();
    }
}
