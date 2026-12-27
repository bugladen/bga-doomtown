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
use Bga\Games\doomtown\cards\dt2\actions\Action_24121;

class _24121 extends Deed implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24121';
        $this->Title = clienttranslate('Nickel Night Inn');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 121;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Controller Noon, Boot:</b> Boot a dude with a value of 3 or less at a nearby location.');
        $this->Flavor = clienttranslate('"The drinks are as hard as the beds, probably to help you forget about where it is you\'re staying." -Forster Cooke');
        $this->Keywords = [
            clienttranslate('Private'),
            clienttranslate('Saloon'),
        ];
        $this->Illustrator = 'Kamila Szutenberg';
        $this->Image = '24121.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 6;
        $this->Value = 'Diams6';
        $this->Cost = 4;
        $this->Control = 1;
        $this->Production = 2;

        $this->Actions = [
            new Action_24121(),
        ];

        $this->resetCard();
    }
}
