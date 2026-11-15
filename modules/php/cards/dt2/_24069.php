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

class _24069 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24069';
        $this->Title = clienttranslate('Andreas Andregg');
        $this->Gang = clienttranslate('Law Dogs');
        $this->GangCode = 'lawdogs';
        $this->GangLetter = 'l';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 69;
        $this->Quantity = 2;
        $this->Text = clienttranslate('');
        $this->Flavor = clienttranslate('"He thought his fancy gadgets had a chance against the Sloane Gang until Alice ran him down. Any scientists who join the law against me will fare just as well." -Dave "Slim" Gorman');
        $this->Keywords = [
            clienttranslate('Deputy'),
            clienttranslate('Mad Scientist 0'),
        ];
        $this->Illustrator = 'Alvaro Calvo Escudero';
        $this->Image = '24069.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 5;
        $this->Value = 'Spades5';
        $this->Cost = 4;
        $this->Bullets = 0;
        $this->Influence = 2;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
