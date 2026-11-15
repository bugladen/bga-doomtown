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

class _24205 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24205';
        $this->Title = clienttranslate('Spirit Dance');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 205;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout Spirit 10, Boot:</b> A 2-stud Gunslinger token enters play and joins your posse.');
        $this->Flavor = clienttranslate('"Our power is much stronger in the Black Hills. The spirits we call even take the shapes of men." -Black Elk');
        $this->Keywords = [
            clienttranslate('Spirit'),
        ];
        $this->Illustrator = 'Lance Ridenoure';
        $this->Image = '24205.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 8;
        $this->Value = 'Hearts8';
        $this->Cost = 2;

        $this->resetCard();
    }
}
