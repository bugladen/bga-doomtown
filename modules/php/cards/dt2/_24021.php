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

class _24021 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24021';
        $this->Title = clienttranslate('Forster Cooke');
        $this->Gang = clienttranslate('Anarchists');
        $this->GangCode = 'anarchists';
        $this->GangLetter = 'a';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 21;
        $this->Quantity = 2;
        $this->Text = clienttranslate('While Forster is at a Saloon or Casino, your other dudes get +1 bullets and +1 value.');
        $this->Flavor = clienttranslate('"We do our best to assist the Twilight Legion after what happened to Mr. Jackson. A drink for those who fight against the terrors in the world"');
        $this->Keywords = [];
        $this->Illustrator = 'Marcel Stobinski';
        $this->Image = '24021.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 9;
        $this->Value = 'Spades9';
        $this->Cost = 4;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
