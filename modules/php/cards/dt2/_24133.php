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

class _24133 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24133';
        $this->Title = clienttranslate('Walters Creek Distillery');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 133;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Controller Noon, Boot:</b> Boot a Saloon or Casino that you own or control on this street. If you booted a Casino, gain 2 ghost rock. If you booted a Saloon, you may discard a card to draw a card.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Private'),
        ];
        $this->Illustrator = 'Kamila Szutenberg';
        $this->Image = '24133.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 10;
        $this->Value = 'Diams10';
        $this->Cost = 3;
        $this->Control = 1;
        $this->Production = 2;

        $this->resetCard();
    }
}
