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

class _24024 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24024';
        $this->Title = clienttranslate('Stevie Lyndon');
        $this->Gang = clienttranslate('Anarchists');
        $this->GangCode = 'anarchists';
        $this->GangLetter = 'a';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 24;
        $this->Quantity = 2;
        $this->Text = clienttranslate('While casting Hymns, Stevie gets +4 Blessed skill.');
        $this->Flavor = clienttranslate('"I\'ve heard some fools say he\'s so talented he must have sold his soul to the Devil, but out Lord works through his music." - Padre Ernesto de Diaz');
        $this->Keywords = [
            clienttranslate('Blessed 0'),
        ];
        $this->Illustrator = 'David Su';
        $this->Image = '24024.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 12;
        $this->Value = 'Spades12';
        $this->Cost = 2;
        $this->Bullets = 0;
        $this->Influence = 0;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
