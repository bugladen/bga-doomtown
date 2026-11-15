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

class _24166 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24166';
        $this->Title = clienttranslate('Ragged Mule');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 166;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p><b>Shootout, Boot:</b> This dude joins your posse. Pay 1 ghost rock or discard Ragged Mule.</p>
<p></b>Noon, Boot:</b> Move this dude. Pay 1 ghost rock or discard Ragged Mule.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Horse'),
        ];
        $this->Illustrator = 'Jim Pavelec';
        $this->Image = '24166.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 8;
        $this->Value = 'Hearts8';
        $this->Cost = 1;
        $this->Bullets = null;
        $this->Influence = null;
        $this->Shooter = '';

        $this->resetCard();
    }
}
