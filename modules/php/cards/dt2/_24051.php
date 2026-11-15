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

class _24051 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24051';
        $this->Title = clienttranslate('Ursula, The Worm Queen');
        $this->Gang = clienttranslate('Fearmongers');
        $this->GangCode = 'fearmongers';
        $this->GangLetter = 'f';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 51;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>If you are <img src="/web/bundles/dtdbbuilder/images/fearmongers-20.png" title="Fearmongers">, reduce the cost to play Ursula by the number of Hucksters you control.</p>
<p><b>Noon:</b> Attach a Hex from another Huckster you own to Urusula. If that Hex is booted, you may discard a card to unboot it. If you do, its actions may be used an additional time this turn.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Huckster 2'),
            clienttranslate('Abomination'),
        ];
        $this->Illustrator = 'David Su';
        $this->Image = '24051.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 13;
        $this->Value = 'Spades13';
        $this->Cost = 9;
        $this->Bullets = 2;
        $this->Influence = 3;
        $this->Upkeep = 2;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
