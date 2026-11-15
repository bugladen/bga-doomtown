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

class _24068 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24068';
        $this->Title = clienttranslate('Padre Ernesto de Diaz');
        $this->Gang = clienttranslate('Law Dogs');
        $this->GangCode = 'lawdogs';
        $this->GangLetter = 'l';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 68;
        $this->Quantity = 2;
        $this->Text = clienttranslate('Whenever an opponent reveals a cheatin\' hand, you may boot one of Ernesto\'s Miracles to draw a card.');
        $this->Flavor = clienttranslate('"The one the newspapers call \'The Deathly Drifter\' - he is not a man. Perhaps he once was, but no longer. His name is Jasper Stone."');
        $this->Keywords = [
            clienttranslate('Blessed 1'),
        ];
        $this->Illustrator = 'Gareth Keenan';
        $this->Image = '24068.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 4;
        $this->Value = 'Spades4';
        $this->Cost = 4;
        $this->Bullets = 0;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
