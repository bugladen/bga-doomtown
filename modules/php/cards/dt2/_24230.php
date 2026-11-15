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

class _24230 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24230';
        $this->Title = clienttranslate('Calling the Cavalry');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 230;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout:</b> During this round\'s resolution, the player with the most Horses in their posse gains +1 hand rank. One dude in your posse becomes a stud until the end of the shootout.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Headline'),
        ];
        $this->Illustrator = 'Riccardo Rullo';
        $this->Image = '24230.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 6;
        $this->Value = 'Clubs6';
        $this->Cost = 0;

        $this->resetCard();
    }
}
