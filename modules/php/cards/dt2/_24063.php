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

use Bga\Games\doomtown\cards\Dude;

class _24063 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24063';
        $this->Title = clienttranslate('Speaks-With-Earth');
        $this->Gang = clienttranslate('First Peoples');
        $this->GangCode = '1stpeoples';
        $this->GangLetter = '1';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 63;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>React, Boot:</b> After an opposing dude moves to this location, boot them. You may unboot a Totem at this location, and its abilities may be used an additional time this turn.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Shaman 1'),
        ];
        $this->Illustrator = 'Grzegorz Bobrowski';
        $this->Image = '24063.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 12;
        $this->Value = 'Spades12';
        $this->Cost = 4;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
