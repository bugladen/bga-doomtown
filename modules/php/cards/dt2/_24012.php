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

class _24012 extends Outfit
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24012';
        $this->Title = clienttranslate('The Sloane Gang');
        $this->Gang = clienttranslate('Outlaws');
        $this->GangCode = 'outlaws';
        $this->GangLetter = 'o';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 12;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon, Boot:</b> Boot your dude in the town square. If that dude is still in the town square at Nightfall, either gain 1 ghost rock per other player, or give that dude 1 permanent control point if they do no already have a control point.');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'Robin Wouters';
        $this->Image = '24012.jpg';
        $this->Suit = null;
        $this->Rank = null;
        $this->Value = '';
        $this->Cost = null;
        $this->Production = 3;
        $this->Wealth = 18;

        $this->resetCard();
    }
}
