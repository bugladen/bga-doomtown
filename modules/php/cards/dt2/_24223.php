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
use Bga\Games\doomtown\cards\dt2\actions\Action_24223_1;
use Bga\Games\doomtown\cards\dt2\actions\Action_24223_2;

class _24223 extends Action implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24223';
        $this->Title = clienttranslate('Belligerence');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 223;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p><b>Noon:</b> Give a wanted dude +1 bullets and +1 influence until Noon next turn.</p>
<p><b>Noon, Pay 1 Ghost Rock:</b> Give a dude 1 bounty to unboot them.</p>');
        $this->Flavor = clienttranslate('"Come at me, mutton-puncher!"');
        $this->Keywords = [];
        $this->Illustrator = 'Sam Wood';
        $this->Image = '24223.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 4;
        $this->Value = 'Clubs4';
        $this->Cost = 0;

        $this->Actions = [
            new Action_24223_1(),
            new Action_24223_2(),
        ];

        $this->resetCard();
    }
}
