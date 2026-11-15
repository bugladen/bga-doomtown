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

class _24013 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24013';
        $this->Title = clienttranslate('Daomei Wang');
        $this->Gang = clienttranslate('Anarchists');
        $this->GangCode = 'anarchists';
        $this->GangLetter = 'a';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 13;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>React:</b> After Daomei enters play during High Noon, move one of your other <img src="/web/bundles/dtdbbuilder/images/anarchists-20.png" title="Anarchists"> dudes <i>(without booting).</i>');
        $this->Flavor = clienttranslate('"I need you Righteous Bandits to find out who\'s doing Farnum\'s dirty work." - Huang Li');
        $this->Keywords = [
            clienttranslate('Transient'),
            clienttranslate('Kung Fu 2'),
        ];
        $this->Illustrator = 'Gabriel Blain';
        $this->Image = '24013.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 1;
        $this->Value = 'Spades1';
        $this->Cost = 2;
        $this->Bullets = 2;
        $this->Influence = 1;
        $this->Upkeep = 2;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
