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

class _24077 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24077';
        $this->Title = clienttranslate('Bass Reeves');
        $this->Gang = clienttranslate('Law Dogs');
        $this->GangCode = 'lawdogs';
        $this->GangLetter = 'l';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 77;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>If you are <img src="/web/bundles/dtdbbuilder/images/lawdogs-20.png" title="Law Dogs">, reduce the cost to play Bass by 1 for each opposing wanted dude.</p>
<p>If your opponent in Bass\' shootout reveals a cheatin\' hand and yours is legal, raise your hand rank by 1.</p>
<p><b>Noon:</b> If Bass is unbooted, cal out or boot a nearby wanted dude. If a call out is accepted by a dude at an adjacent location, boot Bass and move him to that location.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Deputy'),
            clienttranslate('Blessed 1'),
        ];
        $this->Illustrator = 'David Hammond';
        $this->Image = '24077.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 13;
        $this->Value = 'Spades13';
        $this->Cost = 9;
        $this->Bullets = 4;
        $this->Influence = 3;
        $this->Upkeep = 3;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
