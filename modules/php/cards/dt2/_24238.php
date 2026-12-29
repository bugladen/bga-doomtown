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
use Bga\Games\doomtown\cards\dt2\actions\Action_24238;

class _24238 extends Action implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24238';
        $this->Title = clienttranslate('Bounty Hunter');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 238;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon:</b> A 2-stud Gunslinger token enters play at a wanted dude\'s location and calls out that dude, who cannot refuse.');
        $this->Flavor = clienttranslate('"No need to struggle now, hear? You\'re just gonna make it more painful for yourself." - El Anónimo');
        $this->Keywords = [];
        $this->Illustrator = 'David Hovey';
        $this->Image = '24238.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 8;
        $this->Value = 'Clubs8';
        $this->Cost = 2;

        $this->Actions = [
            new Action_24238(),
        ];

        $this->resetCard();
    }
}
