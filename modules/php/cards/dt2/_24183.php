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

class _24183 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24183';
        $this->Title = clienttranslate('Phantom Fingers');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 183;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon/Shootout Hex 6, Boot:</b> Target an opposing dude\'s goods in a nearby location <i>(if this is a shootout, it must be in the shootout).</i> Boot it, and it loses all traits, abilities, and bullet bonuses. If it\'s Mystical or a Gadget, draw a card.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Hex'),
        ];
        $this->Illustrator = 'Andrew Gaia';
        $this->Image = '24183.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 6;
        $this->Value = 'Hearts6';
        $this->Cost = 0;

        $this->resetCard();
    }
}
