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

class _24159 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24159';
        $this->Title = clienttranslate('See-Through Spectacles');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 159;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Resolution, Boot:</b> Choose a card in your draw hand. If it is <font color=red>♥</font>, change its value to a value you do not have in that hand; otherwise, change its suit to <font color=red>♥</font>. This counts as modifying your hand rank.');
        $this->Flavor = clienttranslate('"Well, look at that!"');
        $this->Keywords = [
            clienttranslate('Attire'),
            clienttranslate('Gadget 6'),
        ];
        $this->Illustrator = 'Ikaan Studio';
        $this->Image = '24159.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 6;
        $this->Value = 'Hearts6';
        $this->Cost = 1;
        $this->Bullets = null;
        $this->Influence = 1;
        $this->Shooter = '';

        $this->resetCard();
    }
}
