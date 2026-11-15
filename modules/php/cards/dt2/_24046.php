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

class _24046 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24046';
        $this->Title = clienttranslate('Alan Campbell');
        $this->Gang = clienttranslate('Fearmongers');
        $this->GangCode = 'fearmongers';
        $this->GangLetter = 'f';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 46;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon:</b> Call out a 0-influence dude at this location.');
        $this->Flavor = clienttranslate('"Tarnation, ain\'t no such thing as werewolves. Besides, if\'n there were, it ain\'t gonna be called Alan." -Jimmy Suggs, final words');
        $this->Keywords = [
            clienttranslate('Abomination'),
        ];
        $this->Illustrator = 'Riccardo Rullo';
        $this->Image = '24046.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 8;
        $this->Value = 'Spades8';
        $this->Cost = 4;
        $this->Bullets = 3;
        $this->Influence = 1;
        $this->Upkeep = 2;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
