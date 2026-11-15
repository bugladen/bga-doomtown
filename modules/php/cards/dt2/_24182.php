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

use Bga\Games\doomtown\cards\Spell;

class _24182 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24182';
        $this->Title = clienttranslate('Corporeal Twist');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 182;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout Hex 4, Boot:</b> Give an opposing dude -1 bullets and -2 value. If that dude is aced or discarded during this shootout, this Huckster gains 1 permanent control point.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Hex'),
        ];
        $this->Illustrator = 'Mirco Paganessi';
        $this->Image = '24182.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 5;
        $this->Value = 'Hearts5';
        $this->Cost = 1;

        $this->resetCard();
    }
}
