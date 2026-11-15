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

class _24154 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24154';
        $this->Title = clienttranslate('Tusk');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 154;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>After this card enters play, draw a card.</p>
<p>This dude gets +5 value for the purpose of opposing card effects.</p>');
        $this->Flavor = clienttranslate('"Not a classier tool out there for hunting." -Shelby Hunt');
        $this->Keywords = [
            clienttranslate('Weapon'),
        ];
        $this->Illustrator = 'Ambrose H. Hoilman';
        $this->Image = '24154.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 4;
        $this->Value = 'Hearts4';
        $this->Cost = 1;
        $this->Bullets = 1;
        $this->Influence = null;
        $this->Shooter = clienttranslate('Bonus');

        $this->resetCard();
    }
}
