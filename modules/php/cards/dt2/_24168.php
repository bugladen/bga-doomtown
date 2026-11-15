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

class _24168 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24168';
        $this->Title = clienttranslate('Tin Star');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 168;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>This dude gains the Deputy keyword.</p>
<p>Wanted dudes cannot refuse this dude\'s call-outs.</p>');
        $this->Flavor = clienttranslate('"Recite after me Deborah: \'I follow the path of truth and honor. If I ever stray, this badge and God\'s word will lead me back..." -Abram Grothe');
        $this->Keywords = [];
        $this->Illustrator = 'Ikaan Studio';
        $this->Image = '24168.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 9;
        $this->Value = 'Hearts9';
        $this->Cost = 1;
        $this->Bullets = null;
        $this->Influence = null;
        $this->Shooter = '';

        $this->resetCard();
    }
}
