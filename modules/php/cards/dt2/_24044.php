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

class _24044 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24044';
        $this->Title = clienttranslate('Alfred Byrne');
        $this->Gang = clienttranslate('Fearmongers');
        $this->GangCode = 'fearmongers';
        $this->GangLetter = 'f';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 44;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon:</b> Boot Alfred or one of his attached Hexes to boot an attachment at this location.');
        $this->Flavor = clienttranslate('"Excellent! If they\'re expendable, then we\'ve plenty of blood for the ritual."');
        $this->Keywords = [
            clienttranslate('Huckster 1'),
        ];
        $this->Illustrator = 'Wayne Miller';
        $this->Image = '24044.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 5;
        $this->Value = 'Spades5';
        $this->Cost = 4;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
