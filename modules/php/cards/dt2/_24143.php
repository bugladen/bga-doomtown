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

class _24143 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24143';
        $this->Title = clienttranslate('Baijiu Jar');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 143;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>While at a Saloon, this dude gets +3 value and +1 influence.</p>
<p><b>Shootout, Boot:</b> Discard three cards to draw four cards.</p>');
        $this->Flavor = clienttranslate('"The amount of that stuff Mr. Outang knocks back would kill a man." -Stevie Lyndon');
        $this->Keywords = [
            clienttranslate('Attire'),
        ];
        $this->Illustrator = 'Grzegorz Bobrowski';
        $this->Image = '24143.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 1;
        $this->Value = 'Hearts1';
        $this->Cost = 1;
        $this->Bullets = null;
        $this->Influence = null;
        $this->Shooter = '';

        $this->resetCard();
    }
}
