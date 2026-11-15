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

class _24197 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24197';
        $this->Title = clienttranslate('Consecration');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 197;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Cheatin\' Resolution Miracle 7:</b> One of your dudes becomes a stud and gets +2 bullets and +2 influence until Nightfall. If this is a shootout, reduce your casualties this round by 3.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Miracle'),
        ];
        $this->Illustrator = 'Daniel Jiminez Villalba';
        $this->Image = '24197.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 9;
        $this->Value = 'Hearts9';
        $this->Cost = 0;

        $this->resetCard();
    }
}
