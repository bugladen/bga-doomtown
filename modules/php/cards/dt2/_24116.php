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

class _24116 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24116';
        $this->Title = clienttranslate('Charlie\'s Place');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 116;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Controller Noon, Boot:</b> Give a dude at this location +2 or -2 bullets.');
        $this->Flavor = clienttranslate('"Mr. Landers stopped by, said he spotted Wendy and Lucy on their travels." -Genesee "Gina" Tailfeathers');
        $this->Keywords = [
            clienttranslate('Public'),
            clienttranslate('Saloon'),
        ];
        $this->Illustrator = 'Johnny Morrow';
        $this->Image = '24116.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 5;
        $this->Value = 'Diams5';
        $this->Cost = 3;
        $this->Control = 1;
        $this->Production = 2;

        $this->resetCard();
    }
}
