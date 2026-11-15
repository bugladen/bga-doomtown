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

class _24188 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24188';
        $this->Title = clienttranslate('Forget');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 188;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon Hex 5, Boot:</b> Target an ability printed on a dude at a nearby location. That ability cannot be used until after Nightfall.');
        $this->Flavor = clienttranslate('"It slipped your mind, you say?" -Jonah Essex');
        $this->Keywords = [
            clienttranslate('Hex'),
        ];
        $this->Illustrator = 'Matthew Sweeney';
        $this->Image = '24188.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 11;
        $this->Value = 'Hearts11';
        $this->Cost = 0;

        $this->resetCard();
    }
}
