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

class _24218 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24218';
        $this->Title = clienttranslate('...It\'s Who You Know');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 218;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon:</b> One of your dudes calls out an opposing dude at their location. If accepted, your dude becomes a stud for this shootout. When forming shootout hands this shootout, all dudes use their influence instead of bullets to determine how many cards each player draws <i>(but keep their bullet type)</i>.');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'Teejay Ralph Villahermosa';
        $this->Image = '24218.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 3;
        $this->Value = 'Clubs3';
        $this->Cost = 0;

        $this->resetCard();
    }
}
