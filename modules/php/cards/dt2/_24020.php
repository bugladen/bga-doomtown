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

class _24020 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24020';
        $this->Title = clienttranslate('Yunxu Jiang');
        $this->Gang = clienttranslate('Anarchists');
        $this->GangCode = 'anarchists';
        $this->GangLetter = 'a';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 20;
        $this->Quantity = 2;
        $this->Text = clienttranslate('While Yunxu Jiang is in a shootout at a location you control, each of your other dudes in the posse gets +1 bullets and +1 value.');
        $this->Flavor = clienttranslate('"You will <b>not</b> harm these people."');
        $this->Keywords = [
            clienttranslate('Kung Fu 1'),
        ];
        $this->Illustrator = 'Biagio D\'Alessandro';
        $this->Image = '24020.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 7;
        $this->Value = 'Spades7';
        $this->Cost = 4;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
