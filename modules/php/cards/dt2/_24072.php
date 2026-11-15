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

class _24072 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24072';
        $this->Title = clienttranslate('Drew Beauman');
        $this->Gang = clienttranslate('Law Dogs');
        $this->GangCode = 'lawdogs';
        $this->GangLetter = 'l';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 72;
        $this->Quantity = 2;
        $this->Text = clienttranslate('Whenever an opponent reveals a cheatin\' hand and yours is legal, Drew may immediately attempt to invent a Gadget without booting <i>(other requirements of inventing must still be met.)</i>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Mad Scientist 1'),
        ];
        $this->Illustrator = 'Mirco Paganessi';
        $this->Image = '24072.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 7;
        $this->Value = 'Spades7';
        $this->Cost = 4;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
