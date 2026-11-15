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

class _24247 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24247';
        $this->Title = clienttranslate('Too Much Attention');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 247;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p><b>Noon:</b> Boot a wanted dude.</p>
<p><b>Noon:</b> Boot a card worth one or more control points.</p>');
        $this->Flavor = clienttranslate('"Which part o\'target folks that people won\'t miss\' did you not understand, Grimes?" - Ursula, the Worm Queen');
        $this->Keywords = [];
        $this->Illustrator = 'Larry Wilson';
        $this->Image = '24247.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 10;
        $this->Value = 'Clubs10';
        $this->Cost = 0;

        $this->resetCard();
    }
}
