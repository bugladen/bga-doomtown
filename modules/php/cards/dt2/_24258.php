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

use Bga\Games\doomtown\cards\Joker;

class _24258 extends Joker
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24258';
        $this->Title = clienttranslate('Joker (black)');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 258;
        $this->Quantity = 1;
        $this->Text = clienttranslate('<p>This card is only used for draw hands and pulls.</p>
<p></p>
<p>You choose its suit and value. Ace the joker after use.</p>');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'Bryon Wackwitz';
        $this->Image = '24258.jpg';
        $this->Suit = null;
        $this->Rank = null;
        $this->Value = '';
        $this->Cost = null;

        $this->resetCard();
    }
}
