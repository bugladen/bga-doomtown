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
use Bga\Games\doomtown\cards\dt2\actions\Action_24235;

class _24235 extends Action implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24235';
        $this->Title = clienttranslate('Kidnappin\'');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 235;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon Job, Boot:</b> Mark an opposing dude. Your posse must have more total bullets than the marked dude. Give 1 bounty to each dude that joins your posse during the job. If successful, discard the mark.');
        $this->Flavor = clienttranslate('"Let\'s go for a ride." - Landon Grimes');
        $this->Keywords = [];
        $this->Illustrator = 'William O\'Connor';
        $this->Image = '24235.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 7;
        $this->Value = 'Clubs7';
        $this->Cost = 0;

        $this->Actions = [
            new Action_24235(),
        ];

        $this->resetCard();
    }
}
