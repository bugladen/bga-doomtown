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

class _24174 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24174';
        $this->Title = clienttranslate('Rapier');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 174;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>If there is an unbooted non-Melee Weapon in the opposing posse, Rapier provides +0 bullets.</p>
<p>This dude gets +1 value.</p>');
        $this->Flavor = clienttranslate('"An elegant tool from a more civilized age." -Alexander Sequoia');
        $this->Keywords = [
            clienttranslate('Weapon'),
            clienttranslate('Melee'),
        ];
        $this->Illustrator = 'Monstre Ink Studios';
        $this->Image = '24174.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 11;
        $this->Value = 'Hearts11';
        $this->Cost = 1;
        $this->Bullets = 2;
        $this->Influence = null;
        $this->Shooter = clienttranslate('Bonus');

        $this->resetCard();
    }
}
