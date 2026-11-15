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

class _24170 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24170';
        $this->Title = clienttranslate('Jael\'s Guile');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 170;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Cheatin\' Resolution, Boot:</b> If your hand is cheatin\', you must boot this dude to use this ability. The cheatin\' player boots or discards a dude in their posse, then boots or discards a dude in their posse. Wanted dudes must be chosen if possible.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Mystical'),
            clienttranslate('Weapon'),
            clienttranslate('Melee'),
        ];
        $this->Illustrator = 'Riccardo Rullo';
        $this->Image = '24170.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 10;
        $this->Value = 'Hearts10';
        $this->Cost = 1;
        $this->Bullets = null;
        $this->Influence = null;
        $this->Shooter = '';

        $this->resetCard();
    }
}
