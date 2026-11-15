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

class _24152 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24152';
        $this->Title = clienttranslate('Disingenuine Currency Press');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 152;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>After this Gadget is invented, gain 4 ghost rock.</p>
<p>When this Gadget is discarded from play, its owner draws a card.</p>');
        $this->Flavor = clienttranslate('"Running a business is easy. Why don\'t more people just print their own money?" -Tallulah "Lula" Morgan');
        $this->Keywords = [
            clienttranslate('Gadget 5'),
        ];
        $this->Illustrator = 'Marcel Stobinski';
        $this->Image = '24152.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 4;
        $this->Value = 'Hearts4';
        $this->Cost = 2;
        $this->Bullets = null;
        $this->Influence = null;
        $this->Shooter = '';

        $this->resetCard();
    }
}
