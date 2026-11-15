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

class _24229 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24229';
        $this->Title = clienttranslate('Rabbit\'s Deception');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 229;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout Tao Technique:</b> Send this dude home booted. If they were unbooted when you played this card, you may also send an opposing dude home booted. <b>Combo</b> if there is a stud in the opposing posse.');
        $this->Flavor = clienttranslate('"Try to keep up!" - Hao-T\'e Zui');
        $this->Keywords = [
            clienttranslate('Technique'),
            clienttranslate('Tao of the Jade Rabbit'),
        ];
        $this->Illustrator = 'David Su';
        $this->Image = '24229.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 5;
        $this->Value = 'Clubs5';
        $this->Cost = 0;

        $this->resetCard();
    }
}
