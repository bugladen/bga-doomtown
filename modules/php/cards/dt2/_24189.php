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

class _24189 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24189';
        $this->Title = clienttranslate('Blood Curse');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 189;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon Hex 9, Boot:</b> A dude at a nearby location gets -1 influence and -1 bullets.');
        $this->Flavor = clienttranslate('"A little manipulation goes a long way." -Sylvester Heath');
        $this->Keywords = [
            clienttranslate('Hex'),
        ];
        $this->Illustrator = 'Abrar Ajmal';
        $this->Image = '24189.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 12;
        $this->Value = 'Hearts12';
        $this->Cost = 1;

        $this->resetCard();
    }
}
