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

class _24150 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24150';
        $this->Title = clienttranslate('Culpability Scientizer');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 150;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>After this is invented, give a dude 2 bounty.</p>
<p><b>Noon:</b> Discard this card to call out a wanted dude at this location. If this results in a shootout, make a shootout play before the Dealer makes the first play.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Gadget 3'),
        ];
        $this->Illustrator = 'B.A. Miller';
        $this->Image = '24150.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 3;
        $this->Value = 'Hearts3';
        $this->Cost = 1;
        $this->Bullets = null;
        $this->Influence = null;
        $this->Shooter = '';

        $this->resetCard();
    }
}
