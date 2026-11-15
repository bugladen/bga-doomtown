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

class _24194 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24194';
        $this->Title = clienttranslate('Confession');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 194;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p><b>Noon Miracle 5, Boot:</b> Transfer one bounty from a dude at a nearby location to your stash.</p>
<p><b>Noon Miracle 6, Boot:</b> Give a dude at this location one bounty. You may boot this dude to target a dude in an adjacent location instead.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Miracle'),
        ];
        $this->Illustrator = 'Larry Wilson';
        $this->Image = '24194.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 5;
        $this->Value = 'Hearts5';
        $this->Cost = 1;

        $this->resetCard();
    }
}
