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

class _24030 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24030';
        $this->Title = clienttranslate('Diego Linares');
        $this->Gang = clienttranslate('Entrepreneurs');
        $this->GangCode = 'entrepreneurs';
        $this->GangLetter = 'e';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 30;
        $this->Quantity = 2;
        $this->Text = clienttranslate('While inventing a Horse or Sidekick, Diego gets +4 Mad Scientist.');
        $this->Flavor = clienttranslate('"A master of his craft, but I think getting the barnyard smell right is a step too far." -Arnold Stewart');
        $this->Keywords = [
            clienttranslate('Mad Scientist 0'),
        ];
        $this->Illustrator = 'David Su';
        $this->Image = '24030.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 7;
        $this->Value = 'Spades7';
        $this->Cost = 3;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
