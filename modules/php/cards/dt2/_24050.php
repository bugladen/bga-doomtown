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

class _24050 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24050';
        $this->Title = clienttranslate('Jia Mein');
        $this->Gang = clienttranslate('Fearmongers');
        $this->GangCode = 'fearmongers';
        $this->GangLetter = 'f';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 50;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout Repeat:</b> Attach a Hex to Jia Mein <i>(paying all costs)</i> to make him a stud. <i>(This ability can be used while booted, and in a location you do not control.)</i>');
        $this->Flavor = clienttranslate('"Your plan for Deadwood intrigues me, Ms. Perivale."');
        $this->Keywords = [
            clienttranslate('Huckster 1'),
        ];
        $this->Illustrator = 'James Starr King';
        $this->Image = '24050.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 12;
        $this->Value = 'Spades12';
        $this->Cost = 6;
        $this->Bullets = 2;
        $this->Influence = 2;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
