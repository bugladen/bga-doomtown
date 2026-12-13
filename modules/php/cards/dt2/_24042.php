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

class _24042 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24042';
        $this->Title = clienttranslate('The Brute');
        $this->Gang = clienttranslate('Fearmongers');
        $this->GangCode = 'fearmongers';
        $this->GangLetter = 'f';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 42;
        $this->Quantity = 2;
        $this->Text = clienttranslate('When you ace The Brute to cover casualties in a shootout, reduce your remaining casualties by 2.');
        $this->Flavor = clienttranslate('"You\'d think all that tearing would deter him from flexing so much, but it just fuels his act. The crowds love it." -Avie Cline');
        $this->Keywords = [
            clienttranslate('Abomination'),
        ];
        $this->Illustrator = 'David Hueso';
        $this->Image = '24042.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 4;
        $this->Value = 'Spades4';
        $this->Cost = 2;
        $this->Bullets = 1;
        $this->Influence = 0;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }

    /**
     * When aced to cover casualties: reduce remaining by 2 (on top of normal ace cover).
     */
    public function getCasualtyAceRemainingReduction(): int
    {
        return 2;
    }
}
