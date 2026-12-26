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

use Bga\Games\doomtown\cards\ActionTrait;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\IHasActions;
use Bga\Games\doomtown\cards\dt2\actions\Action_24125;

class _24125 extends Deed implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24125';
        $this->Title = clienttranslate('Circle M Ranch');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 125;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Controller Noon, Boot:</b> If you have 3 or fewer cards in your hand, draw a card.');
        $this->Flavor = clienttranslate('"If it weren\'t for the Morgan Cattle Company, Gomorra would have surely become a ghost town by now." -Irving Patterson');
        $this->Keywords = [
            clienttranslate('Private'),
            clienttranslate('Ranch'),
        ];
        $this->Illustrator = 'David Hueso';
        $this->Image = '24125.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 8;
        $this->Value = 'Diams8';
        $this->Cost = 3;
        $this->Control = 1;
        $this->Production = 2;

        $this->Actions = [
            new Action_24125(),
        ];

        $this->resetCard();
    }
}
