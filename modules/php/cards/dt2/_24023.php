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

class _24023 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24023';
        $this->Title = clienttranslate('Jim Hexter');
        $this->Gang = clienttranslate('Anarchists');
        $this->GangCode = 'anarchists';
        $this->GangLetter = 'a';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 23;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout Repeat:</b> Pay 1 ghost rock to the controller of the opposing posse\'s leader or mark to make Jim a stud. You may use this ability once per shootout.');
        $this->Flavor = clienttranslate('"We\'ll need to bribe people for more information. So we\'ll need to steal from them first to afford it."');
        $this->Keywords = [];
        $this->Illustrator = 'Biagio D\'Alessandro';
        $this->Image = '24023.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 11;
        $this->Value = 'Spades11';
        $this->Cost = 3;
        $this->Bullets = 3;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
