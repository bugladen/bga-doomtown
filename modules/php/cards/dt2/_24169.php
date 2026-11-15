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

class _24169 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24169';
        $this->Title = clienttranslate('Wendy\'s Teethkickers');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 169;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>React, Boot:</b> After another player\'s dude goes home booted from this location, this dude gets +1 influence until end of the turn. Unboot this dude.');
        $this->Flavor = clienttranslate('"Dang! Hope I can buff that out."');
        $this->Keywords = [
            clienttranslate('Attire'),
        ];
        $this->Illustrator = 'Mirco Paganessi';
        $this->Image = '24169.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 9;
        $this->Value = 'Hearts9';
        $this->Cost = 2;
        $this->Bullets = null;
        $this->Influence = 1;
        $this->Shooter = '';

        $this->resetCard();
    }
}
