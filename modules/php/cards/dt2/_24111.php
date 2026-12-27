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
use Bga\Games\doomtown\cards\dt2\actions\Action_24111;

class _24111 extends Deed implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24111';
        $this->Title = clienttranslate('The Orphanage');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 111;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Controller Noon, Boot:</b> All deeds with 2 or more control points get -1 control points and +2 production until after the next Production phase.');
        $this->Flavor = clienttranslate('"Why is there a jackalope in the kitchen?" -Willa Mae MacGowan');
        $this->Keywords = [
            clienttranslate('Private'),
            clienttranslate('Government'),
        ];
        $this->Illustrator = 'Ikaan Studios';
        $this->Image = '24111.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 3;
        $this->Value = 'Diams3';
        $this->Cost = 2;
        $this->Control = 1;
        $this->Production = 1;

        $this->Actions = [
            new Action_24111(),
        ];

        $this->resetCard();
    }
}
