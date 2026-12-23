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
use Bga\Games\doomtown\cards\dt2\actions\Action_24226;

class _24226 extends Action implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24226';
        $this->Title = clienttranslate('Hiding in the Shadows');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 226;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon:</b> Target one of your dudes. Other players cannot target or affect that dude with Shootout abilities.');
        $this->Flavor = clienttranslate('"It may not be the most glamorous tactic, but it sure beats getting shot." - Agent John "Aces" Radcliffe');
        $this->Keywords = [];
        $this->Illustrator = 'Abrar Ajmal';
        $this->Image = '24226.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 5;
        $this->Value = 'Clubs5';
        $this->Cost = 0;

        $this->Actions = [
            new Action_24226(),
        ];

        $this->resetCard();
    }
}
