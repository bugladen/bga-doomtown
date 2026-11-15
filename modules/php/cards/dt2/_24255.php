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

class _24255 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24255';
        $this->Title = clienttranslate('Election Day Slaughter');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 255;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon Job, Boot:</b> Mark the town square. Each other player may unboot a dude in town. If successful, each other player must ace one of their dudes in town.');
        $this->Flavor = clienttranslate('"The bloodshed that day was more than regrettable. Please let me escape my past." - Jessica Patchett');
        $this->Keywords = [];
        $this->Illustrator = 'Jonathan Moore';
        $this->Image = '24255.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 13;
        $this->Value = 'Clubs13';
        $this->Cost = 1;

        $this->resetCard();
    }
}
