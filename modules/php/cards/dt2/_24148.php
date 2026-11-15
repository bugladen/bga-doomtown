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

use Bga\Games\doomtown\cards\Goods;

class _24148 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24148';
        $this->Title = clienttranslate('Peacemaker');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 148;
        $this->Quantity = 2;
        $this->Text = clienttranslate('This dude cannot be changed to a draw. This dude cannot have their bullets lowered by another players\' Shootout ability.');
        $this->Flavor = clienttranslate('"Gets a lot more peaceful once you\'ve pistol whipped all the troublemakers." -"Thunder Boy" Nabbe');
        $this->Keywords = [
            clienttranslate('Weapon'),
        ];
        $this->Illustrator = 'Ikaan Studio';
        $this->Image = '24148.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 2;
        $this->Value = 'Hearts2';
        $this->Cost = 2;
        $this->Bullets = 1;
        $this->Influence = null;
        $this->Shooter = clienttranslate('Bonus');

        $this->resetCard();
    }
}
