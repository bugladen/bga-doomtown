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

class _24007 extends Outfit
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24007';
        $this->Title = clienttranslate('Black Hills Guardians');
        $this->Gang = clienttranslate('First Peoples');
        $this->GangCode = '1stpeoples';
        $this->GangLetter = '1';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 7;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>Dudes may not refuse your call outs at Holy Grounds.</p>
<p><b>Shootout Repeat:</b> Boot a Holy Ground you control to move one of your dudes there into your posse.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Holy Ground'),
        ];
        $this->Illustrator = 'Allan Pollack';
        $this->Image = '24007.jpg';
        $this->Suit = null;
        $this->Rank = null;
        $this->Value = '';
        $this->Cost = null;
        $this->Production = 3;
        $this->Wealth = 19;

        $this->resetCard();
    }
}
