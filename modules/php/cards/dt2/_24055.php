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

class _24055 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24055';
        $this->Title = clienttranslate('Lydia Bear-Hands');
        $this->Gang = clienttranslate('First Peoples');
        $this->GangCode = '1stpeoples';
        $this->GangLetter = '1';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 55;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Resolution, Boot:</b> Boot Lydia\'s Spirit to give one of your dudes Harrowed until the end of the shootout.');
        $this->Flavor = clienttranslate('"I have seen too much suffering at the hands of the forces of evil, but the Twilight Legion needs me to do my part."');
        $this->Keywords = [
            clienttranslate('Shaman 0'),
        ];
        $this->Illustrator = 'Biagio D\'Alessandro';
        $this->Image = '24055.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 6;
        $this->Value = 'Spades6';
        $this->Cost = 5;
        $this->Bullets = 0;
        $this->Influence = 2;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
