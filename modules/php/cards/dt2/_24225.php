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

class _24225 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24225';
        $this->Title = clienttranslate('Rabbit\'s Lunar Leap');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 225;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout Tao Technique:</b> This dude joins your posse. You may unboot this dude. <b>Combo</b> if there are more dudes in the opposing posse.');
        $this->Flavor = clienttranslate('"The cow jumped over the moon? What nonsense! Me, on the other hand..." - Xui Yin Chen');
        $this->Keywords = [
            clienttranslate('Technique'),
            clienttranslate('Tao of the Jade Rabbit'),
        ];
        $this->Illustrator = 'Mirco Paganessi';
        $this->Image = '24225.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 4;
        $this->Value = 'Clubs4';
        $this->Cost = 0;

        $this->resetCard();
    }
}
