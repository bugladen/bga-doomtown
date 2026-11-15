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

class _24248 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24248';
        $this->Title = clienttranslate('Unprepared');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 248;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p><b>Shootout:</b> Boot a dude and give them -1 bullets. They cannot use their abilities.</p>
<p><b>Shootout:</b> Boot up to 2 cards attached to a dude. Those cards lose all traits, abilities, and bullet bonuses.</p>');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'Gabriel Blain';
        $this->Image = '24248.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 10;
        $this->Value = 'Clubs10';
        $this->Cost = 0;

        $this->resetCard();
    }
}
