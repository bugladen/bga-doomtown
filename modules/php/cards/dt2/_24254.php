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

use Bga\Games\doomtown\cards\Action;

class _24254 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24254';
        $this->Title = clienttranslate('Thirst for Blood');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 254;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout:</b> Target your dude with 1 or more influence. That dude becomes a stud or gains +2 bullets; you may increase their bounty by 1 to gain both bonuses instead. Reduce that dude\'s influence by 1 until after Sundown.');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'Pete Venters';
        $this->Image = '24254.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 12;
        $this->Value = 'Clubs12';
        $this->Cost = 0;

        $this->resetCard();
    }
}
