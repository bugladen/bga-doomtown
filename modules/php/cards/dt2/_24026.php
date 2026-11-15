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

class _24026 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24026';
        $this->Title = clienttranslate('Irving Patterson');
        $this->Gang = clienttranslate('Entrepreneurs');
        $this->GangCode = 'entrepreneurs';
        $this->GangLetter = 'e';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 26;
        $this->Quantity = 2;
        $this->Text = clienttranslate('When Irving joins a posse, gain 1 ghost rock.');
        $this->Flavor = clienttranslate('"Sometimes I think that even I could run this company better than Miss Lula. She burns through our coffers faster than a bullet."');
        $this->Keywords = [];
        $this->Illustrator = 'Matthew Sweeney';
        $this->Image = '24026.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 1;
        $this->Value = 'Spades1';
        $this->Cost = 4;
        $this->Bullets = 0;
        $this->Influence = 2;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
