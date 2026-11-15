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

class _24147 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24147';
        $this->Title = clienttranslate('Hawley\'s Rose');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 147;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>This dude gains the Abomination keyword.</p>
<p>During Sundown, this dude gets +1 influence and an additional +1 influence if there\'s an opposing dude at this deed.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Mystical'),
            clienttranslate('Attire'),
        ];
        $this->Illustrator = 'Marcel Stobinski';
        $this->Image = '24147.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 2;
        $this->Value = 'Hearts2';
        $this->Cost = 1;
        $this->Bullets = null;
        $this->Influence = null;
        $this->Shooter = '';

        $this->resetCard();
    }
}
