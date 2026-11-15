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

class _24109 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24109';
        $this->Title = clienttranslate('Pettigrew\'s Pawnshop');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 109;
        $this->Quantity = 2;
        $this->Text = clienttranslate('After a non-Gadget goods is brought into play, this deed\'s controller gains 1 ghost rock.');
        $this->Flavor = clienttranslate('"Best thing is, they don\'t ask any questions!" -Baker Andrews');
        $this->Keywords = [
            clienttranslate('Private'),
        ];
        $this->Illustrator = 'Hinkle/Silva Art';
        $this->Image = '24109.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 2;
        $this->Value = 'Diams2';
        $this->Cost = 3;
        $this->Control = 1;
        $this->Production = 1;

        $this->resetCard();
    }
}
