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

class _24261 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24261';
        $this->Title = clienttranslate('Gunslinger');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 261;
        $this->Quantity = 2;
        $this->Text = clienttranslate('Cannot be included in decks. Remove this token from the game after this shootout.');
        $this->Flavor = clienttranslate('"I can be hired to do anything in this world someone needs done, except make a decision for \'em." - El Anónimo');
        $this->Keywords = [
            clienttranslate('Token'),
            clienttranslate('Non-Unique'),
        ];
        $this->Illustrator = 'Riccardo Rullo';
        $this->Image = '24261.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 1;
        $this->Value = 'Spades1';
        $this->Cost = 0;
        $this->Bullets = 2;
        $this->Influence = 0;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
