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

class _24028 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24028';
        $this->Title = clienttranslate('Chuan "Jen" Qí');
        $this->Gang = clienttranslate('Entrepreneurs');
        $this->GangCode = 'entrepreneurs';
        $this->GangLetter = 'e';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 28;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>While Jen has a Horse, she gets +1 Influence.</p>
<p>While Jen has a Gadget, she gets +2 Bullets.</p>');
        $this->Flavor = clienttranslate('"The fight against Stone feels neverending"');
        $this->Keywords = [
            clienttranslate('Mad Scientist 0'),
        ];
        $this->Illustrator = 'Mirco Paganessi';
        $this->Image = '24028.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 5;
        $this->Value = 'Spades5';
        $this->Cost = 3;
        $this->Bullets = 0;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
