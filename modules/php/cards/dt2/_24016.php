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

class _24016 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24016';
        $this->Title = clienttranslate('Natalya');
        $this->Gang = clienttranslate('Anarchists');
        $this->GangCode = 'anarchists';
        $this->GangLetter = 'a';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 16;
        $this->Quantity = 2;
        $this->Text = clienttranslate('At the start of the Production phase, if you have less ghost rock in your stash than each other player and Natalya is at a deed, you gain the production of the deed this turn and other players do not.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Abomination'),
        ];
        $this->Illustrator = 'Biagio D\'Alessandro';
        $this->Image = '24016.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 4;
        $this->Value = 'Spades4';
        $this->Cost = 3;
        $this->Bullets = 2;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
