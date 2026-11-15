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

class _24149 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24149';
        $this->Title = clienttranslate('Bowie Knife');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 149;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>You may attach this card to your dude in a posse <i>(paying all costs)</i> as a Shootout play <i>(even to a booted dude, or at a location you don\'t control.)</i></p>
<p>This dude is a stud. If there is an unbooted non-Melee Weapon in the opposing posse, Bowie Knife provides no bullet bonus and does not make this dude a stud.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Melee'),
            clienttranslate('Weapon'),
        ];
        $this->Illustrator = 'Kamila Szutenberg';
        $this->Image = '24149.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 3;
        $this->Value = 'Hearts3';
        $this->Cost = 1;
        $this->Bullets = 1;
        $this->Influence = null;
        $this->Shooter = clienttranslate('Bonus');

        $this->resetCard();
    }
}
