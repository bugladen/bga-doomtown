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

class _24244 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24244';
        $this->Title = clienttranslate('Trick Shooting');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 244;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout:</b> Give your dude +1 bullets. Pull. If the pull is red, look at a number of cards from the top of your deck equal to your dude\'s bullet rating and put one of them into your hand.');
        $this->Flavor = clienttranslate('"Pick a card, then toss it high in the air for me." - "Thunder Boy" Nabbe');
        $this->Keywords = [];
        $this->Illustrator = 'Pete Venters';
        $this->Image = '24244.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 9;
        $this->Value = 'Clubs9';
        $this->Cost = 0;

        $this->resetCard();
    }
}
