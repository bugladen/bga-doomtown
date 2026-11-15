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

class _24239 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24239';
        $this->Title = clienttranslate('Ridden Down');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 239;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon:</b> Boot your horse to send a dude without a Horse at that location home booted.');
        $this->Flavor = clienttranslate('"It\'s more fun this way. Ride, boys!" - Lane Healey');
        $this->Keywords = [];
        $this->Illustrator = 'David Hueso';
        $this->Image = '24239.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 8;
        $this->Value = 'Clubs8';
        $this->Cost = 0;

        $this->resetCard();
    }
}
