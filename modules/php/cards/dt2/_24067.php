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

class _24067 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24067';
        $this->Title = clienttranslate('Tommy Harden');
        $this->Gang = clienttranslate('Law Dogs');
        $this->GangCode = 'lawdogs';
        $this->GangLetter = 'l';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 67;
        $this->Quantity = 2;
        $this->Text = clienttranslate('If your opponent in Tommy\'s shootout reveals a cheatin\' hand raise your hand rank by 1 this round. If your draw hand is also legal, raise it by 2 instead.');
        $this->Flavor = clienttranslate('"He couldn\'t catch me, but he did catch Hawley\'s plague." -Allie Hensman');
        $this->Keywords = [
            clienttranslate('Deputy'),
        ];
        $this->Illustrator = 'David Hovey';
        $this->Image = '24067.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 3;
        $this->Value = 'Spades3';
        $this->Cost = 5;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
