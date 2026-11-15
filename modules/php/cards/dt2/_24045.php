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

class _24045 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24045';
        $this->Title = clienttranslate('Bobo');
        $this->Gang = clienttranslate('Fearmongers');
        $this->GangCode = 'fearmongers';
        $this->GangLetter = 'f';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 45;
        $this->Quantity = 2;
        $this->Text = clienttranslate('Bobo gets a bullet bonus equal to the highest Huckster skill rating in play.');
        $this->Flavor = clienttranslate('"May he rot in the hell he surely came from." -Nathan Shane');
        $this->Keywords = [
            clienttranslate('Abomination'),
        ];
        $this->Illustrator = 'Larry Wilson';
        $this->Image = '24045.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 6;
        $this->Value = 'Spades6';
        $this->Cost = 1;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 3;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
