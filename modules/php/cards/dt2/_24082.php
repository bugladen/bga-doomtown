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

class _24082 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24082';
        $this->Title = clienttranslate('Miranda Clarke');
        $this->Gang = clienttranslate('Outlaws');
        $this->GangCode = 'outlaws';
        $this->GangLetter = 'o';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 82;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>While Miranda has a control point, she gets +1 influence.</p>
<p>While Miranda has at least 2 bounty, she gets +2 bullets.</p>');
        $this->Flavor = clienttranslate('"With Slim in charge of the gang, Gomorra\'s an interesting place to be again."');
        $this->Keywords = [];
        $this->Illustrator = 'Inna Vjuzhanina';
        $this->Image = '24082.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 4;
        $this->Value = 'Spades4';
        $this->Cost = 3;
        $this->Bullets = 0;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
