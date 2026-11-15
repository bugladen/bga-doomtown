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

class _24175 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24175';
        $this->Title = clienttranslate('Yagn\'s Mechanical Skeleton');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 175;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>This dude gains the Gadget keyword.</p>
<p><b>React, Boot:</b> When this dude would be moved or booted by another player\'s ability, they do not move or boot.</p>');
        $this->Flavor = clienttranslate('"Who\'s Yagn? Who cares, this is great!" - Chuan "Jen" Qi');
        $this->Keywords = [
            clienttranslate('Weapon'),
            clienttranslate('Attire'),
            clienttranslate('Horse'),
            clienttranslate('Gadget 9'),
        ];
        $this->Illustrator = 'Grzegorz Bobrowski';
        $this->Image = '24175.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 11;
        $this->Value = 'Hearts11';
        $this->Cost = 2;
        $this->Bullets = 2;
        $this->Influence = 1;
        $this->Shooter = clienttranslate('Bonus');

        $this->resetCard();
    }
}
