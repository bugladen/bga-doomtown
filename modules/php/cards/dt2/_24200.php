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

use Bga\Games\doomtown\cards\Spell;

class _24200 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24200';
        $this->Title = clienttranslate('Sword of the Spirit');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 200;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon Miracle 7:</b> Give a dude +1 bullets. While that dude has a Melee Weapon, they become a stud and cannot be affected by opposing spells.');
        $this->Flavor = clienttranslate('"I beseech you, Lord: protect her."');
        $this->Keywords = [
            clienttranslate('Miracle'),
        ];
        $this->Illustrator = 'Mirco Paganessi';
        $this->Image = '24200.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 13;
        $this->Value = 'Hearts13';
        $this->Cost = 0;

        $this->resetCard();
    }
}
