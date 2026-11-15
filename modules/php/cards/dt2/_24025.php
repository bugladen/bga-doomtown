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

class _24025 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24025';
        $this->Title = clienttranslate('Hao-T\'e Zui, The Mad Monk');
        $this->Gang = clienttranslate('Anarchists');
        $this->GangCode = 'anarchists';
        $this->GangLetter = 'a';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 25;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>If you are <img src="/web/bundles/dtdbbuilder/images/anarchists-20.png" title="Anarchists">, reduce the cost to play Hao-T\'e Zui by the number of different locations with at least one of your dudes.</p>
<p><b>Shootout, Boot:</b> Discard an opposing goods.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Harrowed'),
            clienttranslate('Kung Fu 3'),
        ];
        $this->Illustrator = 'Brad Miller';
        $this->Image = '24025.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 13;
        $this->Value = 'Spades13';
        $this->Cost = 8;
        $this->Bullets = 3;
        $this->Influence = 2;
        $this->Upkeep = 2;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
