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

class _24097 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24097';
        $this->Title = clienttranslate('Roderick Byre');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 97;
        $this->Quantity = 2;
        $this->Text = clienttranslate('');
        $this->Flavor = clienttranslate('"He could have been good for this town. But sometimes that means they can\'t live to see the chance." -Miranda Clarke');
        $this->Keywords = [
            clienttranslate('Mad Scientist 1'),
        ];
        $this->Illustrator = 'Jonathan Moore';
        $this->Image = '24097.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 7;
        $this->Value = 'Spades7';
        $this->Cost = 5;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
