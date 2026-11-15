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

class _24214 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24214';
        $this->Title = clienttranslate('Bottom Dealin\'');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 214;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Cheatin\' Resolution:</b> Discard the cheatin\' player\'s draw hand and replace it with the top five cards of your deck <i>(those cards still go to your discard pile)</i>.');
        $this->Flavor = clienttranslate('"They never see it comin\'." - Zeb Whateley-Dupont');
        $this->Keywords = [];
        $this->Illustrator = 'Edward Fetterman';
        $this->Image = '24214.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 2;
        $this->Value = 'Clubs2';
        $this->Cost = 0;

        $this->resetCard();
    }
}
