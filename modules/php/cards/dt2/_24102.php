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

class _24102 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24102';
        $this->Title = clienttranslate('Nicodemus Whateley');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 102;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>While your dudes are at in-town deeds, they gain the ability: "<b>Noon, Boot:</b> If this dude has 1 or more influence, give Nicodemus a control point, to a maximum of 3."</p>
<p>At Nightfall, or if he is ever at home, Nicodemus loses all his control points.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Huckster 3'),
        ];
        $this->Illustrator = 'David Hammond';
        $this->Image = '24102.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 12;
        $this->Value = 'Spades12';
        $this->Cost = 7;
        $this->Bullets = 1;
        $this->Influence = 3;
        $this->Upkeep = 3;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
