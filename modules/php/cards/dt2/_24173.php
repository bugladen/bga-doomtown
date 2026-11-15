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

class _24173 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24173';
        $this->Title = clienttranslate('Buffalo Rifle');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 173;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout, Boot:</b> This dude joins a posse at an adjacent location without moving or booting.');
        $this->Flavor = clienttranslate('"They won\'t even see me comin\'. Mostly because I don\'t have to get outta this spot." -Reggie Mallard');
        $this->Keywords = [
            clienttranslate('Weapon'),
        ];
        $this->Illustrator = 'Ikaan Studios';
        $this->Image = '24173.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 11;
        $this->Value = 'Hearts11';
        $this->Cost = 1;
        $this->Bullets = null;
        $this->Influence = null;
        $this->Shooter = '';

        $this->resetCard();
    }
}
