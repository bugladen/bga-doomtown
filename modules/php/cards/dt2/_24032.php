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

use Bga\Games\doomtown\cards\Dude;

class _24032 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24032';
        $this->Title = clienttranslate('Jon Longstride');
        $this->Gang = clienttranslate('Entrepreneurs');
        $this->GangCode = 'entrepreneurs';
        $this->GangLetter = 'e';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 32;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Boot:</b> Unboot Jon\'s Horse. You may use an ability of the Horse an additional time this turn.');
        $this->Flavor = clienttranslate('"I\'ve never met a man more at home in the saddle than him."');
        $this->Keywords = [];
        $this->Illustrator = 'Avlaro Calvo Escudero';
        $this->Image = '24032.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 8;
        $this->Value = 'Spades8';
        $this->Cost = 4;
        $this->Bullets = 2;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
