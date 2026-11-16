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

class _24037 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24037';
        $this->Title = clienttranslate('POST-A-TRON');
        $this->Gang = clienttranslate('Entrepreneurs');
        $this->GangCode = 'entrepreneurs';
        $this->GangLetter = 'e';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 37;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>You can include POST-A-TRON in your starting gang.If you do, you must boot a Mad Scientist, who make a skill check of difficulty 6. If you fail, or cannot make, the skill check, discard POST-A-TRON.</p>
<p><b>Noon, Boot:</b> if POST-A-TRON is at the town square, gain 3 ghost rock.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Gadget 6'),
        ];
        $this->Illustrator = 'Grzegorz Bobrowski';
        $this->Image = '24037.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 12;
        $this->Value = 'Spades12';
        $this->Cost = 3;
        $this->Bullets = 2;
        $this->Influence = 0;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }

    public function canBeInStartingGang(): bool
    {
        return true;
    }
}
