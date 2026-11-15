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

use Bga\Games\doomtown\cards\Outfit;

class _24010 extends Outfit
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24010';
        $this->Title = clienttranslate('Saved By Grace');
        $this->Gang = clienttranslate('Law Dogs');
        $this->GangCode = 'lawdogs';
        $this->GangLetter = 'l';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 10;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon, Boot:</b> Target your skilled dude that is not at home to make a skill check against a difficulty of 7. If successful, boot your dude to look at the top five cards of your deck plus your dude\'s Blessed rating. You may discard a card from your hand to add one of those cards to your hand. Shuffle your deck. Gain 1 ghost rock.');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'Biagio D\'Allessandro';
        $this->Image = '24010.jpg';
        $this->Suit = null;
        $this->Rank = null;
        $this->Value = '';
        $this->Cost = null;
        $this->Production = 3;
        $this->Wealth = 19;

        $this->resetCard();
    }
}
