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

class _24146 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24146';
        $this->Title = clienttranslate('Bluetick');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 146;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon, Boot:</b> Move this dude to the location of a wanted dude.');
        $this->Flavor = clienttranslate('"This hound\'s nose for crime is even more impressive than mine!" -Clyde Owens');
        $this->Keywords = [
            clienttranslate('Sidekick'),
        ];
        $this->Illustrator = 'Ikaan Studio';
        $this->Image = '24146.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 2;
        $this->Value = 'Hearts2';
        $this->Cost = 2;
        $this->Bullets = null;
        $this->Influence = null;
        $this->Shooter = '';

        $this->resetCard();
    }
}
