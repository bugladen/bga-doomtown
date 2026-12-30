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
use Bga\Games\doomtown\cards\ActionTrait;
use Bga\Games\doomtown\cards\IHasActions;
use Bga\Games\doomtown\cards\dt2\actions\Action_24257;

class _24257 extends Action implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24257';
        $this->Title = clienttranslate('Point Blank');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 257;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Resolution:</b> Boot your non-token stud dude in this posse. Your opponent must ace a dude in their posse with lower bullets than your dude\'s bullets.');
        $this->Flavor = clienttranslate('"At this range? With this gadget? Don\'t worry, even if I miss, I won\'t miss." - Adelaide Rose');
        $this->Keywords = [];
        $this->Illustrator = 'German Ponce';
        $this->Image = '24257.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 13;
        $this->Value = 'Clubs13';
        $this->Cost = 0;

        $this->Actions = [
            new Action_24257(),
        ];

        $this->resetCard();
    }
}
