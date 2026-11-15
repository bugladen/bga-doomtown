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

class _24245 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24245';
        $this->Title = clienttranslate('Crushing Inevitability');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 245;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout Tao Technique, Boot:</b> Target an opposing dude. If that dude is booted, they do not contribute to draw hands this round. If the target has a lower value than this dude, then they must be selected as the first casualty this round.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Technique'),
            clienttranslate('Tao of Zhu Bajie'),
        ];
        $this->Illustrator = 'Riccardo Rullo';
        $this->Image = '24245.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 10;
        $this->Value = 'Clubs10';
        $this->Cost = 0;

        $this->resetCard();
    }
}
