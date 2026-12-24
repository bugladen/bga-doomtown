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
use Bga\Games\doomtown\cards\dt2\actions\Action_24236;

class _24236 extends Action implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24236';
        $this->Title = clienttranslate('Pinned Down');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 236;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout:</b> Target dude must be selected as the first casualty. If they are chosen as a shooter, they get -3 bullets.');
        $this->Flavor = clienttranslate('"Anybody want to lend a hand? Sniper\'s got a bead on me!" - Enrique Dos Santos');
        $this->Keywords = [];
        $this->Illustrator = 'Mark Poole';
        $this->Image = '24236.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 7;
        $this->Value = 'Clubs7';
        $this->Cost = 0;

        $this->Actions = [
            new Action_24236(),
        ];

        $this->resetCard();
    }
}
