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

class _24161 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24161';
        $this->Title = clienttranslate('Hydro-Puncher');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 161;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>This dude can attach two Weapons. If this dude is not a Gadget, both Weapons must be Melee. While this dude has two Weapons attached, they are a stud.</p>
<p><b>Shootout, Boot:</b> Boot an opposing dude and one of their attached cards.</p>');
        $this->Flavor = clienttranslate('"Now THAT packs a wallop!"');
        $this->Keywords = [
            clienttranslate('Melee'),
            clienttranslate('Weapon'),
            clienttranslate('Gadget 5'),
        ];
        $this->Illustrator = 'Ikaan Studio';
        $this->Image = '24161.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 7;
        $this->Value = 'Hearts7';
        $this->Cost = 1;
        $this->Bullets = 2;
        $this->Influence = null;
        $this->Shooter = clienttranslate('Bonus');

        $this->resetCard();
    }
}
