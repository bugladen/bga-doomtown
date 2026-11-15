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

use Bga\Games\doomtown\cards\Dude;

class _24091 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24091';
        $this->Title = clienttranslate('Walter Jameson');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 91;
        $this->Quantity = 2;
        $this->Text = clienttranslate('While Walter is at a deed owned by an opposing player, he gets +1 influence.');
        $this->Flavor = clienttranslate('"Maybe the Pioneer\'s own ace reporter can shed some light on the disappearances around here."');
        $this->Keywords = [];
        $this->Illustrator = 'Teejay Ralph Villahermosa';
        $this->Image = '24091.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 1;
        $this->Value = 'Spades1';
        $this->Cost = 3;
        $this->Bullets = 0;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
