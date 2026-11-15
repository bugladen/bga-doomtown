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

class _24017 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24017';
        $this->Title = clienttranslate('Xui Yin Chen');
        $this->Gang = clienttranslate('Anarchists');
        $this->GangCode = 'anarchists';
        $this->GangLetter = 'a';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 17;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout, Boot:</b> All dudes in Xui Yin Chen\'s posse become studs and get +1 influence.');
        $this->Flavor = clienttranslate('"Sadly, it was only upon her death that her brother finally took things seriously." -He Fang');
        $this->Keywords = [
            clienttranslate('Kung Fu 3'),
        ];
        $this->Illustrator = 'Mario Wibisono';
        $this->Image = '24017.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 4;
        $this->Value = 'Spades4';
        $this->Cost = 4;
        $this->Bullets = 1;
        $this->Influence = 2;
        $this->Upkeep = 2;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
