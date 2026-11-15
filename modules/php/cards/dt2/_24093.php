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

class _24093 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24093';
        $this->Title = clienttranslate('Ramiro Mendoza');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 93;
        $this->Quantity = 2;
        $this->Text = clienttranslate('Whenever Ramiro joins a posse, pay 1 ghost rock or discard him.');
        $this->Flavor = clienttranslate('"\'You get what you pay for\' was a compliment in his case, not an insult." -Jessica Patchett');
        $this->Keywords = [];
        $this->Illustrator = 'Jonathan Moore';
        $this->Image = '24093.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 3;
        $this->Value = 'Spades3';
        $this->Cost = 3;
        $this->Bullets = 3;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
