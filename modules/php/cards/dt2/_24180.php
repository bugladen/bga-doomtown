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

class _24180 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24180';
        $this->Title = clienttranslate('Silver-Weaved Staff');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 180;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout, Boot:</b> Boot an opposing spell.');
        $this->Flavor = clienttranslate('"The silver apparently deflects harmful energies. I admit, it\'s less disgusting than most defenses against the magic arts." -Valeria Batten');
        $this->Keywords = [
            clienttranslate('Mystical'),
            clienttranslate('Melee'),
            clienttranslate('Weapon'),
        ];
        $this->Illustrator = 'Drew Tucker';
        $this->Image = '24180.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 13;
        $this->Value = 'Hearts13';
        $this->Cost = 1;
        $this->Bullets = 1;
        $this->Influence = null;
        $this->Shooter = clienttranslate('Bonus');

        $this->resetCard();
    }
}
