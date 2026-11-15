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

class _24193 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24193';
        $this->Title = clienttranslate('Lay On Hands');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 193;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>React Miracle 6, Boot:</b> When another dude at a nearby location would be discarded as a casualty or aced at any time, boot this Blessed to send that dude home booted instead. That dude does not unboot during Nightfall this turn.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Miracle'),
        ];
        $this->Illustrator = 'David Su';
        $this->Image = '24193.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 4;
        $this->Value = 'Hearts4';
        $this->Cost = 1;

        $this->resetCard();
    }
}
