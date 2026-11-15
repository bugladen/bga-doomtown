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

class _24049 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24049';
        $this->Title = clienttranslate('Kevin Wainwright');
        $this->Gang = clienttranslate('Fearmongers');
        $this->GangCode = 'fearmongers';
        $this->GangLetter = 'f';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 49;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon:</b> Move Kevin to a location with a Huckster <i>(without booting.)</i> Kevin becomes a stud.');
        $this->Flavor = clienttranslate('"I heard Abram cut him down during his hunt for Adler. Good riddance, I never liked the little creep." -Avie Cline');
        $this->Keywords = [];
        $this->Illustrator = 'Mark Behm';
        $this->Image = '24049.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 11;
        $this->Value = 'Spades11';
        $this->Cost = 5;
        $this->Bullets = 3;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
