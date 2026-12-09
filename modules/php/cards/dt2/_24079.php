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
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\IHasActions;
use Bga\Games\doomtown\cards\dt2\actions\Action_24079;

class _24079 extends Dude implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24079';
        $this->Title = clienttranslate('Ike Clanton');
        $this->Gang = clienttranslate('Outlaws');
        $this->GangCode = 'outlaws';
        $this->GangLetter = 'o';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 79;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon, Boot:</b> Give a deed Rowdy until after the next Production phase. <i>(Control of a Rowdy deed is checked with bullets instead of influence.)</i>');
        $this->Flavor = clienttranslate('"I\'m lookin\' for Holliday or an Earp. You find \'em, and you tell \'em they got a fight comin\'!"');
        $this->Keywords = [];
        $this->Illustrator = 'Sabrina Pugnale';
        $this->Image = '24079.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 1;
        $this->Value = 'Spades1';
        $this->Cost = 4;
        $this->Bullets = 0;
        $this->Influence = 2;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->Actions = [
            new Action_24079(),
        ];

        $this->resetCard();
    }
}
