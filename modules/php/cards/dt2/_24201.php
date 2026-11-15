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

class _24201 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24201';
        $this->Title = clienttranslate('Sun-Touched Raven');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 201;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout Spirit 6, Boot:</b> Look at the top five cards of your deck. You may discard up to three of them. You may boot this Shaman to draw a card.');
        $this->Flavor = clienttranslate('"Guidance comes in many forms."');
        $this->Keywords = [
            clienttranslate('Spirit'),
            clienttranslate('Sidekick'),
        ];
        $this->Illustrator = 'Biagio D\'Alessandro';
        $this->Image = '24201.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 1;
        $this->Value = 'Hearts1';
        $this->Cost = 1;

        $this->resetCard();
    }
}
