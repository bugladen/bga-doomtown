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

class _24242 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24242';
        $this->Title = clienttranslate('Ricochet');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 242;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Cheatin\' Resolution:</b> The cheating player discards their shooter. If your hand is legal, you do not take casualties this round and draw a card.');
        $this->Flavor = clienttranslate('"Bullets are hardly a threat when pitted against turtle\'s protection." - Black Elk');
        $this->Keywords = [];
        $this->Illustrator = 'Wayne Miller';
        $this->Image = '24242.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 9;
        $this->Value = 'Clubs9';
        $this->Cost = 0;

        $this->resetCard();
    }
}
