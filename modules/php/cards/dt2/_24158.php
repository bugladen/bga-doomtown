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

class _24158 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24158';
        $this->Title = clienttranslate('Roan');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 158;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>React, Boot:</b> When joining a posse, this dude does not boot <i>(this does not allow a booted dude to join a posse).</i>');
        $this->Flavor = clienttranslate('"Good for a short burst of speed but not for endurance." -Maggie Harris');
        $this->Keywords = [
            clienttranslate('Horse'),
        ];
        $this->Illustrator = 'Ikaan Studio';
        $this->Image = '24158.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 6;
        $this->Value = 'Hearts6';
        $this->Cost = 1;
        $this->Bullets = null;
        $this->Influence = null;
        $this->Shooter = '';

        $this->resetCard();
    }
}
