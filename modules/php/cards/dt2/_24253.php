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

class _24253 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24253';
        $this->Title = clienttranslate('No Turning Back');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 253;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p><b>Noon:</b> Ace a dude you own and control to gain ghost rock equal to their cost.</p>
<p><b>Resolution:</b> Ace a dude you own and control to reduce your casualties this round to zero. Target dude gets +2 bullets and becomes a stud until the end of the shootout. Your dudes cannot flee this round.</p>');
        $this->Flavor = clienttranslate('"I knew it was a fight for our lives." - Wyatt Earp');
        $this->Keywords = [];
        $this->Illustrator = 'Charles Urbach';
        $this->Image = '24253.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 12;
        $this->Value = 'Clubs12';
        $this->Cost = 0;

        $this->resetCard();
    }
}
