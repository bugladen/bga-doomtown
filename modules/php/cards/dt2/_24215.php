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

class _24215 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24215';
        $this->Title = clienttranslate('Make the Smart Choice');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 215;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout:</b> Reduce a dude\'s bullets by their influence. That dude\'s controller may send them home booted <i>(even if already booted)</i>.');
        $this->Flavor = clienttranslate('"It would be for the best if you just sold up and left town." - E.B. Farnum');
        $this->Keywords = [];
        $this->Illustrator = 'Jonathan Moore';
        $this->Image = '24215.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 2;
        $this->Value = 'Clubs2';
        $this->Cost = 0;

        $this->resetCard();
    }
}
