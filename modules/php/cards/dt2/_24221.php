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
use Bga\Games\doomtown\cards\dt2\actions\Action_24221;

class _24221 extends Action implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24221';
        $this->Title = clienttranslate('Sun in Yer Eyes');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 221;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout:</b> Target dude in this shootout gets -2 bullets or becomes a draw. You may spend 1 ghost rock to give both effects to that dude.');
        $this->Flavor = clienttranslate('"High noon? Too cliche. I do my killing before breakfast. Easier on the stomach." - El Anónimo');
        $this->Keywords = [];
        $this->Illustrator = 'Anthony Grabski';
        $this->Image = '24221.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 3;
        $this->Value = 'Clubs3';
        $this->Cost = 0;

        $this->Actions = [
            new Action_24221(),
        ];

        $this->resetCard();
    }
}
