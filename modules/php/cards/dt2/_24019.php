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

class _24019 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24019';
        $this->Title = clienttranslate('Emre, The Turkish Bear (Exp.1)');
        $this->Gang = clienttranslate('Anarchists');
        $this->GangCode = 'anarchists';
        $this->GangLetter = 'a';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 19;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Repeat React:</b> After Emre successfully performs a Technique during a shootout, draw a card and give Emre +1 bullets. You may use this ability once per shootout.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Kung Fu 1'),
            clienttranslate('Experienced 1'),
        ];
        $this->Illustrator = 'Ikaan Studio';
        $this->Image = '24019.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 6;
        $this->Value = 'Spades6';
        $this->Cost = 4;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
