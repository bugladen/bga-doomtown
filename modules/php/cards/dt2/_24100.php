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

class _24100 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24100';
        $this->Title = clienttranslate('Angela Payne');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 100;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon, Boot:</b> If Angela is at a deed you do not own, gain 2 ghost rock.');
        $this->Flavor = clienttranslate('"She was hired to help against Sloane back in Gomorra. I recommend her again for our current predicament." -"Mahogany" Jackson');
        $this->Keywords = [];
        $this->Illustrator = 'Matthew Sweeney';
        $this->Image = '24100.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 10;
        $this->Value = 'Spades10';
        $this->Cost = 6;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
