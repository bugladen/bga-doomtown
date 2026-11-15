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

class _24135 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24135';
        $this->Title = clienttranslate('Hellstromme Plant #9');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 135;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Controller Noon/Shootout, Pay 1 Ghost Rock, boot:</b> Target a dude you own and control. Unboot the the target\'s Horse or Gadget, and you may use one of the abilities on that attachment an additional time this turn.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Private'),
            clienttranslate('Ranch'),
        ];
        $this->Illustrator = 'H. Ed Cox';
        $this->Image = '24135.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 11;
        $this->Value = 'Diams11';
        $this->Cost = 3;
        $this->Control = 1;
        $this->Production = 2;

        $this->resetCard();
    }
}
