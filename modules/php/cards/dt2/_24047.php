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

class _24047 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24047';
        $this->Title = clienttranslate('Sylvester Heath');
        $this->Gang = clienttranslate('Fearmongers');
        $this->GangCode = 'fearmongers';
        $this->GangLetter = 'f';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 47;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon:</b> Boot Sylvester\'s attached Hex or Mystical goods to move to an in-town location.');
        $this->Flavor = clienttranslate('"In my shop we\'ve even got the very cards Wild Bill was holding when he died. Sure you don\'t wanna stop in?"');
        $this->Keywords = [
            clienttranslate('Huckster 1'),
        ];
        $this->Illustrator = 'Larry Wilson';
        $this->Image = '24047.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 9;
        $this->Value = 'Spades9';
        $this->Cost = 4;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
