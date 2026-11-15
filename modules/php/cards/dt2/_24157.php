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

class _24157 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24157';
        $this->Title = clienttranslate('Xemo\'s Turban');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 157;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon Repeat, Boot, Pull:</b> If the pull is not ♣, you may pay 1 ghost rock to draw a card, discard a card, and unboot Xemo\'s Turban.');
        $this->Flavor = clienttranslate('"It didn\'t save Xemo..." -Rham');
        $this->Keywords = [
            clienttranslate('Experimental'),
            clienttranslate('Attire'),
            clienttranslate('Gadget 5'),
        ];
        $this->Illustrator = 'Ikaan Studio';
        $this->Image = '24157.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 5;
        $this->Value = 'Hearts5';
        $this->Cost = 0;
        $this->Bullets = null;
        $this->Influence = 1;
        $this->Shooter = '';

        $this->resetCard();
    }
}
