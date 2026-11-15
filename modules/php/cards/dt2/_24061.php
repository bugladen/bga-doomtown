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

class _24061 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24061';
        $this->Title = clienttranslate('Bloody Teeth');
        $this->Gang = clienttranslate('First Peoples');
        $this->GangCode = '1stpeoples';
        $this->GangLetter = '1';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 61;
        $this->Quantity = 2;
        $this->Text = clienttranslate('');
        $this->Flavor = clienttranslate('"He\'s reticent about the nickname, but not even death could keep him from defending our peoples." -Alexander Sequoia');
        $this->Keywords = [
            clienttranslate('Harrowed'),
            clienttranslate('Shaman 1'),
        ];
        $this->Illustrator = 'Michele Frigo';
        $this->Image = '24061.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 10;
        $this->Value = 'Spades10';
        $this->Cost = 6;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
