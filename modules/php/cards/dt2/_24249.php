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

use Bga\Games\doomtown\cards\Action;

class _24249 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24249';
        $this->Title = clienttranslate('Flight of the Lepus');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 249;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Cheatin\' Resolution:</b> Target up to two dudes controlled by you or the cheatin\' player. If you revealed a legal hand, you may target one additional dude. Move those dudes home. If this is as shootout, you may boot them.');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'Monztre Ink Studios';
        $this->Image = '24249.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 11;
        $this->Value = 'Clubs11';
        $this->Cost = 0;

        $this->resetCard();
    }
}
