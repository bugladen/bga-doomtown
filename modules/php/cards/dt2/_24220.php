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
use Bga\Games\doomtown\cards\dt2\actions\Action_24220;

class _24220 extends Action implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24220';
        $this->Title = clienttranslate('The Stakes Just Rose');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 220;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout:</b> One of your dudes joins your posse and becomes a stud.');
        $this->Flavor = clienttranslate('"Your associates didn\'t stop meddling in my business, Farnum, so I\'ve brought in some help." - Huang Li');
        $this->Keywords = [];
        $this->Illustrator = 'Cristian Chihaia';
        $this->Image = '24220.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 3;
        $this->Value = 'Clubs3';
        $this->Cost = 0;

        $this->Actions = [
            new Action_24220(),
        ];

        $this->resetCard();
    }
}
