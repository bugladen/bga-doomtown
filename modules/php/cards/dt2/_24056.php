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

class _24056 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24056';
        $this->Title = clienttranslate('The Mixer');
        $this->Gang = clienttranslate('First Peoples');
        $this->GangCode = '1stpeoples';
        $this->GangLetter = '1';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 56;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout:</b> Target dude ignores all bullet modifiers from opponents\' actions and abilities.');
        $this->Flavor = clienttranslate('"I seek my brothers and sisters in the Dakotas, where the Great Dance allows my people to thrive."');
        $this->Keywords = [];
        $this->Illustrator = 'David Su';
        $this->Image = '24056.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 6;
        $this->Value = 'Spades6';
        $this->Cost = 4;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
