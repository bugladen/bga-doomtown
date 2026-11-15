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

class _24034 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24034';
        $this->Title = clienttranslate('Jarrett Blake');
        $this->Gang = clienttranslate('Entrepreneurs');
        $this->GangCode = 'entrepreneurs';
        $this->GangLetter = 'e';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 34;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout:</b> If Jarrett has a Horse, swap him with one of your dudes in the posse (Jarrett moves to the shootout\'s location and joins the posse. The other dude moves to Jarrett\'s original location and leaves the posse).');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'D\'Alessandro';
        $this->Image = '24034.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 9;
        $this->Value = 'Spades9';
        $this->Cost = 5;
        $this->Bullets = 2;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
