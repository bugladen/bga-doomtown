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

class _24022 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24022';
        $this->Title = clienttranslate('He Fang');
        $this->Gang = clienttranslate('Anarchists');
        $this->GangCode = 'anarchists';
        $this->GangLetter = 'a';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 22;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon, Boot:</b> Play a non-Gadget Abomination from your hand at this location, reducing its cost by 2.');
        $this->Flavor = clienttranslate('"Ghost miners? Perhaps we can release these troubled souls, and guide them toward rebirth."');
        $this->Keywords = [
            clienttranslate('Blessed 0'),
            clienttranslate('Kung Fu 0'),
        ];
        $this->Illustrator = 'Ramon Puasa Jr.';
        $this->Image = '24022.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 10;
        $this->Value = 'Spades10';
        $this->Cost = 4;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
