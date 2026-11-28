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
use Bga\Games\doomtown\cards\IHasReacts;
use Bga\Games\doomtown\cards\ReactTrait;
use Bga\Games\doomtown\cards\dt2\reacts\React_24086;

class _24086 extends Dude implements IHasReacts
{
    use ReactTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24086';
        $this->Title = clienttranslate('Dave "Slim" Gorman');
        $this->Gang = clienttranslate('Outlaws');
        $this->GangCode = 'outlaws';
        $this->GangLetter = 'o';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 86;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>React:</b> After Dave casts a Shootout Hex, you may discard the Hex to have all dudes currently in the shootout become a draw for this round.');
        $this->Flavor = clienttranslate('"I run Gomorra\'s streets now."');
        $this->Keywords = [
            clienttranslate('Huckster 1'),
        ];
        $this->Illustrator = 'David Hammond';
        $this->Image = '24086.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 7;
        $this->Value = 'Spades7';
        $this->Cost = 5;
        $this->Bullets = 1;
        $this->Influence = 2;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        // WHY: Printed Reacts live in React_NNNNN (7s Reaction_*), not on the Dude
        // and not as Action_NNNNN — hub scanners must never treat them as plays.
        $this->Reacts = [
            new React_24086(),
        ];

        $this->resetCard();
    }
}
