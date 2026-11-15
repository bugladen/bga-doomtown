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

class _24011 extends Outfit
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24011';
        $this->Title = clienttranslate('Deadwood Miner\'s Alliance');
        $this->Gang = clienttranslate('Outlaws');
        $this->GangCode = 'outlaws';
        $this->GangLetter = 'o';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 11;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>Your dudes with 4 or more bounty are worth +1 control points while in the town square.</p>
<p><b>Noon, Boot:</b> Boot your dude at a location you do not own. If the location is Public, give them 2 bounty and gain 1 ghost rock. If the location is Private, give them 1 bounty and gain 2 ghost rock.</p>');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'Ron Spencer';
        $this->Image = '24011.jpg';
        $this->Suit = null;
        $this->Rank = null;
        $this->Value = '';
        $this->Cost = null;
        $this->Production = 3;
        $this->Wealth = 17;

        $this->resetCard();
    }
}
