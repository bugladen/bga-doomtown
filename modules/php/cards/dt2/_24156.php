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

use Bga\Games\doomtown\cards\Goods;

class _24156 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24156';
        $this->Title = clienttranslate('Pearl-Handled Revolver');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 156;
        $this->Quantity = 2;
        $this->Text = clienttranslate('This dude is a stud.');
        $this->Flavor = clienttranslate('"Flashy gun. You got the skill to go with it?" -Baker Andrews');
        $this->Keywords = [
            clienttranslate('Weapon'),
        ];
        $this->Illustrator = 'Ikaan Studio';
        $this->Image = '24156.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 5;
        $this->Value = 'Hearts5';
        $this->Cost = 1;
        // Printed stud +0 — makes the dude a stud with no bullet bonus.
        $this->Bullets = 0;
        $this->Influence = null;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
