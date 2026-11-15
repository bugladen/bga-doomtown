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

use Bga\Games\doomtown\cards\Goods;

class _24179 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24179';
        $this->Title = clienttranslate('Fancy New Hat');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 179;
        $this->Quantity = 2;
        $this->Text = clienttranslate('This dude\'s influence cannot be reduced by other players\' abilities.');
        $this->Flavor = clienttranslate('"One per customer now, ya hear?" -Pettigrew');
        $this->Keywords = [
            clienttranslate('Attire'),
        ];
        $this->Illustrator = 'Ambrose H. Hoilman';
        $this->Image = '24179.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 13;
        $this->Value = 'Hearts13';
        $this->Cost = 1;
        $this->Bullets = null;
        $this->Influence = 1;
        $this->Shooter = '';

        $this->resetCard();
    }
}
