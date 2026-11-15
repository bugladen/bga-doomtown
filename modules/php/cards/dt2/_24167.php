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

class _24167 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24167';
        $this->Title = clienttranslate('Mechanical Horse');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 167;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p><b>Noon Repeat, Pay 1 Ghost Rock:</b> Move this dude to an adjacent location.</p>
<p><b>Noon Repeat, Pay 2 Ghost Rock:</b> Move this dude.</p>
<p><b>React, Boot:</b> Prevent this dude from booting when they join a posse <i>(this does not let a booted dude join a posse).</i></p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Horse'),
            clienttranslate('Gadget 5'),
        ];
        $this->Illustrator = 'Cris Domaus';
        $this->Image = '24167.jpg';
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
