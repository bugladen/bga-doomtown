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

class _24178 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24178';
        $this->Title = clienttranslate('Soul Cage');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 178;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Cheatin\' Resolution, Boot:</b> Choose an Abomination from your discard pile or Boot Hill with a cost equal to or lower than the cheatin\' hand\'s rank. Put it into play at this location, reducing its cost to zero. If this is a shootout, it joins your posse.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Mystical'),
        ];
        $this->Illustrator = 'Riccardo Rullo';
        $this->Image = '24178.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 12;
        $this->Value = 'Hearts12';
        $this->Cost = 3;
        $this->Bullets = null;
        $this->Influence = null;
        $this->Shooter = '';

        $this->resetCard();
    }
}
