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

use Bga\Games\doomtown\cards\Deed;

class _24115 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24115';
        $this->Title = clienttranslate('Dead Dog Tavern');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 115;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<i>(Control of Rowdy deeds is determined by bullets instead of influence.)</i>');
        $this->Flavor = clienttranslate('"Poor attorneys. Turns out more than just a dog died in there. Gotta say, though, I feel a lot worse for the dog. The folks some of these fools defended, it\'s no wonder they went out like this." -Xiong "Wendy" Cheng');
        $this->Keywords = [
            clienttranslate('Private'),
            clienttranslate('Saloon'),
            clienttranslate('Rowdy'),
        ];
        $this->Illustrator = 'Abrar Ajmal';
        $this->Image = '24115.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 4;
        $this->Value = 'Diams4';
        $this->Cost = 3;
        $this->Control = 1;
        $this->Production = 2;

        $this->resetCard();
    }
}
