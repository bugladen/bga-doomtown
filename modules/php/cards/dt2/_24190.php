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

use Bga\Games\doomtown\cards\Spell;

class _24190 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24190';
        $this->Title = clienttranslate('Sight Beyond Sight');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 190;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p><b>Noon Hex 6, Boot:</b> Look at a random card in an opponent\'s hand.</p>
<p><b>Noon Hex 9, Boot:</b> Look at two random cards in an opponent\'s hand.</p>
<p><b>Noon Hex 12, Boot:</b> Look at three random cards in an opponent\'s hand.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Hex'),
        ];
        $this->Illustrator = 'Grzegorz Bobrowski';
        $this->Image = '24190.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 13;
        $this->Value = 'Hearts13';
        $this->Cost = 0;

        $this->resetCard();
    }
}
