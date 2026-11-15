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

class _24084 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24084';
        $this->Title = clienttranslate('"Ma" Florence Aims');
        $this->Gang = clienttranslate('Outlaws');
        $this->GangCode = 'outlaws';
        $this->GangLetter = 'o';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 84;
        $this->Quantity = 2;
        $this->Text = clienttranslate('Ma\'s influence is equal to her bounty (maximum 4)');
        $this->Flavor = clienttranslate('"Boys, I need ya in Deadwood. It\'s time to take back yer ol\' pappy\'s mine. Overdue we fix what those Sioux did to him."');
        $this->Keywords = [];
        $this->Illustrator = 'Charles Keegan';
        $this->Image = '24084.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 6;
        $this->Value = 'Spades6';
        $this->Cost = 4;
        $this->Bullets = 3;
        $this->Influence = 0;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
