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

class _24260 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24260';
        $this->Title = clienttranslate('Ancestor Spirit');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 260;
        $this->Quantity = 2;
        $this->Text = clienttranslate('Cannot be included in decks. Remove this token from the game if it leaves this location, or at the end of the turn.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Token'),
        ];
        $this->Illustrator = 'Mirco Paganessi';
        $this->Image = '24260.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 1;
        $this->Value = 'Spades1';
        $this->Cost = 0;
        $this->Bullets = 0;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
