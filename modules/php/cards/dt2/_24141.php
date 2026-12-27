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
use Bga\Games\doomtown\cards\dt2\actions\Action_24141;

class _24141 extends Deed implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24141';
        $this->Title = clienttranslate('Railroad Station');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 141;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Controller Noon, Boot:</b> Move your dude from this location to another location <i>(without booting).</i>');
        $this->Flavor = clienttranslate('"Baird took over running the station after Ivor fell. I\'m done being his delivery boy." -Lane Healey');
        $this->Keywords = [
            clienttranslate('Private'),
        ];
        $this->Illustrator = 'Cristian Chihaia';
        $this->Image = '24141.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 13;
        $this->Value = 'Diams13';
        $this->Cost = 3;
        $this->Control = 1;
        $this->Production = 2;

        $this->Actions = [
            new Action_24141(),
        ];

        $this->resetCard();
    }
}
