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

use Bga\Games\doomtown\cards\Outfit;

class _24006 extends Outfit
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24006';
        $this->Title = clienttranslate('Serpentine Syndicate');
        $this->Gang = clienttranslate('Fearmongers');
        $this->GangCode = 'fearmongers';
        $this->GangLetter = 'f';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 6;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>React, Boot:</b> After your dude successfully casts a spell while not at home, you may discard a card from your hand to gain 1 ghost rock and draw 1 card.');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'Donald Crank';
        $this->Image = '24006.jpg';
        $this->Suit = null;
        $this->Rank = null;
        $this->Value = '';
        $this->Cost = null;
        $this->Production = 3;
        $this->Wealth = 18;

        $this->resetCard();
    }
}
