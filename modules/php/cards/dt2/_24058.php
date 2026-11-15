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

use Bga\Games\doomtown\cards\Dude;

class _24058 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24058';
        $this->Title = clienttranslate('Enapay');
        $this->Gang = clienttranslate('First Peoples');
        $this->GangCode = '1stpeoples';
        $this->GangLetter = '1';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 58;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>Enapay gets +2 influence during High Noon.</p>
<p><b>Noon, Boot:</b> Another dude at this location gets +1 influence.</p>');
        $this->Flavor = clienttranslate('"Rise and defend Deadwood, my brother."');
        $this->Keywords = [
            clienttranslate('Shaman 1'),
        ];
        $this->Illustrator = 'Marjorie Davis';
        $this->Image = '24058.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 8;
        $this->Value = 'Spades8';
        $this->Cost = 3;
        $this->Bullets = 0;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }
}
