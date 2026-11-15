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

class _24103 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24103';
        $this->Title = clienttranslate('Jacqueline Isham');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 103;
        $this->Quantity = 2;
        $this->Text = clienttranslate('When Jacqueline joins a mark\'s posse, or a posse opposing a job, she becomes a stud until the end of the shootout.');
        $this->Flavor = clienttranslate('"Sir, I already told you: I\'m not looking for a fight, but I\'m more than ready to defend what\'s ours. Last Warning."');
        $this->Keywords = [];
        $this->Illustrator = 'Hinkle/Silva Art';
        $this->Image = '24103.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 13;
        $this->Value = 'Spades13';
        $this->Cost = 3;
        $this->Bullets = 2;
        $this->Influence = 0;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
