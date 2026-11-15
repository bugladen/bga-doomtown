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

class _24177 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24177';
        $this->Title = clienttranslate('Guide Horse');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 177;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon, Boot:</b> Move this dude to town square.');
        $this->Flavor = clienttranslate('"Mr. Outang loves this horse. Leads him straight to town, where he can hit up a saloon." -Chuan "Jen" Qi');
        $this->Keywords = [
            clienttranslate('Horse'),
        ];
        $this->Illustrator = 'Marcel Stobinski';
        $this->Image = '24177.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 12;
        $this->Value = 'Hearts12';
        $this->Cost = 1;
        $this->Bullets = null;
        $this->Influence = null;
        $this->Shooter = '';

        $this->resetCard();
    }
}
