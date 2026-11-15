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

class _24192 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24192';
        $this->Title = clienttranslate('Get Behind Me, Satan!');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 192;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Resolution Miracle 5, Boot:</b> Reduce your casualties this round by this dude\'s Blessed rating. Target opposing Abomination does not contribute to the posse\'s draw and stud ratings during the next shootout round.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Miracle'),
        ];
        $this->Illustrator = 'Biagio D\'Alessandro';
        $this->Image = '24192.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 3;
        $this->Value = 'Hearts3';
        $this->Cost = 1;

        $this->resetCard();
    }
}
