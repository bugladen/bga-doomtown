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
use Bga\Games\doomtown\cards\dt2\actions\Action_24216;

class _24216 extends Action implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24216';
        $this->Title = clienttranslate('Mugging');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 216;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon Job:</b> Mark an opposing dude. Boot up to two cards attached to the mark. If the job is successful, send the mark home booted, and you may ace up to two booted cards attached to the mark.');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'Gabriel Blain';
        $this->Image = '24216.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 2;
        $this->Value = 'Clubs2';
        $this->Cost = 0;

        $this->Actions = [
            new Action_24216(),
        ];

        $this->resetCard();
    }
}
