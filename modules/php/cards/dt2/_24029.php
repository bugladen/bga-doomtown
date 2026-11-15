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

class _24029 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24029';
        $this->Title = clienttranslate('Seamus O\'Toole');
        $this->Gang = clienttranslate('Entrepreneurs');
        $this->GangCode = 'entrepreneurs';
        $this->GangLetter = 'e';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 29;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout:</b> Target your dude with a Weapon Gadget in this shootout. Pull. If the pull is a club, reduce that dude to a zero draw. Otherwise, that Gadget gets +2 bullets.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Mad Scientist 2'),
        ];
        $this->Illustrator = 'Cheyenne Wright';
        $this->Image = '24029.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 6;
        $this->Value = 'Spades6';
        $this->Cost = 5;
        $this->Bullets = 0;
        $this->Influence = 2;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
