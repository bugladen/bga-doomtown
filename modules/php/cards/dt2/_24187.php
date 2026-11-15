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

use Bga\Games\doomtown\cards\Spell;

class _24187 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24187';
        $this->Title = clienttranslate('Shadow Walk');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 187;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p><b>Noon Hex 7, Boot:</b> Move this dude <i>(without booting).</i></p>
<p><b>Shootout Hex 7, Boot:</b> This dude joins your posse. You may discard this Hex to make another Shootout play.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Hex'),
        ];
        $this->Illustrator = 'Matthew Sweeney';
        $this->Image = '24187.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 10;
        $this->Value = 'Hearts10';
        $this->Cost = 0;

        $this->resetCard();
    }
}
