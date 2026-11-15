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

class _24062 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24062';
        $this->Title = clienttranslate('Smiling Frog');
        $this->Gang = clienttranslate('First Peoples');
        $this->GangCode = '1stpeoples';
        $this->GangLetter = '1';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 62;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon/Shootout:</b> Discard a card to give Smiling Frog +1 bullets. If the card was <font color=red>♥</font>, he gets +2 bullets instead.');
        $this->Flavor = clienttranslate('"One of these days a Maze Dragon will get at him. I just hope there\'ll be enough of a body left to tend to." -Lydia Bear-Hands');
        $this->Keywords = [];
        $this->Illustrator = 'Riccardo Rullo';
        $this->Image = '24062.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 11;
        $this->Value = 'Spades11';
        $this->Cost = 4;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
