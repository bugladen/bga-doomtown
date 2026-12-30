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
use Bga\Games\doomtown\cards\dt2\actions\Action_24231;

class _24231 extends Action implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24231';
        $this->Title = clienttranslate('Faster on the Draw');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 231;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout:</b> Give your dude +1 bullets. If they are a Deputy, they become a stud. Give one opposing dude -2 bullets.');
        $this->Flavor = clienttranslate('"Having a badge is helpful, but at the end of the day, it matters just as much that you get the drop on\'em." - Bass Reeves');
        $this->Keywords = [];
        $this->Illustrator = 'David Su';
        $this->Image = '24231.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 6;
        $this->Value = 'Clubs6';
        $this->Cost = 0;

        $this->Actions = [
            new Action_24231(),
        ];

        $this->resetCard();
    }
}
