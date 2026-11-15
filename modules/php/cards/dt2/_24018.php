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

class _24018 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24018';
        $this->Title = clienttranslate('Shi Long Peng');
        $this->Gang = clienttranslate('Anarchists');
        $this->GangCode = 'anarchists';
        $this->GangLetter = 'a';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 18;
        $this->Quantity = 2;
        $this->Text = clienttranslate('');
        $this->Flavor = clienttranslate('"I see now why it\'s said he has the strength of a wrathful bodhisattva. He truly seems prepared to stand before demons and protect the townsfolk." - Hao-T\'e Zui');
        $this->Keywords = [
            clienttranslate('Blessed 1'),
            clienttranslate('Kung Fu 1'),
        ];
        $this->Illustrator = 'Biagio D\'Alessandro';
        $this->Image = '24018.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 5;
        $this->Value = 'Spades5';
        $this->Cost = 5;
        $this->Bullets = 0;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
