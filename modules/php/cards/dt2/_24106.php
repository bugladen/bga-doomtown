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

class _24106 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24106';
        $this->Title = clienttranslate('Pony Express');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 106;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Controller Noon, Boot:</b> Discard a card to draw a card.');
        $this->Flavor = clienttranslate('"We might be isolated in the middle of the Sioux Nation, but the riders still get through." -Laura Banks');
        $this->Keywords = [
            clienttranslate('Public'),
        ];
        $this->Illustrator = 'Paolo Parente';
        $this->Image = '24106.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 1;
        $this->Value = 'Diams1';
        $this->Cost = 3;
        $this->Control = 1;
        $this->Production = 2;

        $this->resetCard();
    }
}
