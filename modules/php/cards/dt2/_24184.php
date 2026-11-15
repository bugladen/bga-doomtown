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

class _24184 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24184';
        $this->Title = clienttranslate('Fetch');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 184;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Cheatin\' Resolution Hex 5, Boot:</b> When you discard your draw hand this round, you may place a card from that draw hand into your play hand. If this is a shootout, reduce your casualties by 3 this round.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Hex'),
        ];
        $this->Illustrator = 'Mirco Paganessi';
        $this->Image = '24184.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 7;
        $this->Value = 'Hearts7';
        $this->Cost = 0;

        $this->resetCard();
    }
}
