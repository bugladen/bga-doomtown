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

class _24204 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24204';
        $this->Title = clienttranslate('Owl\'s Insight');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 204;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Cheatin\' Resolution Spirit 5, Boot:</b> Attach any number of goods or spells from your play hand, reducing the cost of each by 1. Draw cards until your play hand is at its maximum size. If this is a shootout, reduce your casualties by 2 this round.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Spirit'),
        ];
        $this->Illustrator = 'Ambrose H. Hoilman';
        $this->Image = '24204.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 7;
        $this->Value = 'Hearts7';
        $this->Cost = 0;

        $this->resetCard();
    }
}
