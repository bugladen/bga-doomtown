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

class _24057 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24057';
        $this->Title = clienttranslate('Mariel Lewis');
        $this->Gang = clienttranslate('First Peoples');
        $this->GangCode = '1stpeoples';
        $this->GangLetter = '1';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 57;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout:</b> If you are not running a job and your posse has higher total influence than the opposing posse, remove a dude from the opposing posse and send them home <i>(without booting).</i>');
        $this->Flavor = clienttranslate('"I\'ve faced vampires and Hawley\'s demons. You don\'t frighten me."');
        $this->Keywords = [];
        $this->Illustrator = 'Biagio D\'Alessandro';
        $this->Image = '24057.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 7;
        $this->Value = 'Spades7';
        $this->Cost = 5;
        $this->Bullets = 1;
        $this->Influence = 2;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
