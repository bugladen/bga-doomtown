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

class _24164 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24164';
        $this->Title = clienttranslate('Flame-Thrower');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 164;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>This dude is a stud.</p>
<p><b>Shootout, Pay 1-3 Ghost Rock, Boot:</b> Raise the bullets on this Gadget by 1 for each ghost rock spent. Each round\'s loser takes 1 extra casualty.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Weapon'),
            clienttranslate('Gadget 8'),
        ];
        $this->Illustrator = 'Larry Wilson';
        $this->Image = '24164.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 8;
        $this->Value = 'Hearts8';
        $this->Cost = 1;
        $this->Bullets = 1;
        $this->Influence = null;
        $this->Shooter = clienttranslate('Bonus');

        $this->resetCard();
    }
}
