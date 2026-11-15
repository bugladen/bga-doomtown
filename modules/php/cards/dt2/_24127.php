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

use Bga\Games\doomtown\cards\Deed;

class _24127 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24127';
        $this->Title = clienttranslate('Pat\'s Perch');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 127;
        $this->Quantity = 2;
        $this->Text = clienttranslate('');
        $this->Flavor = clienttranslate('"Rafi hid out here while he learned to deal with his new way of life. Or unlife, guess I should say. Place still has a strange aura around it, I\'d be careful putting in a claim." -Nathan Shane');
        $this->Keywords = [
            clienttranslate('Private'),
            clienttranslate('Strike'),
            clienttranslate('Out of Town'),
        ];
        $this->Illustrator = 'Wayne Miller';
        $this->Image = '24127.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 8;
        $this->Value = 'Diams8';
        $this->Cost = 1;
        $this->Control = 0;
        $this->Production = 1;

        $this->resetCard();
    }
}
