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

class _24172 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24172';
        $this->Title = clienttranslate('Scoop Hound');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 172;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout, Boot:</b> Shootout plays cannot send dudes home booted <i>(they remain in the posse without booting)</i> or bring dudes into either posse.');
        $this->Flavor = clienttranslate('"Hold that pose!" -Alexis Mirges');
        $this->Keywords = [
            clienttranslate('Sidekick'),
        ];
        $this->Illustrator = 'Bryan Sevilla';
        $this->Image = '24172.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 10;
        $this->Value = 'Hearts10';
        $this->Cost = 2;
        $this->Bullets = null;
        $this->Influence = null;
        $this->Shooter = '';

        $this->resetCard();
    }
}
