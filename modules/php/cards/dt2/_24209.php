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

class _24209 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24209';
        $this->Title = clienttranslate('Ghostly Communion');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 209;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>Your outfit is considered a Holy Ground while casting this spell.</p>
<p><b>Noon Spirit 5, Boot:</b> Move this dude to a Holy Ground or a location adjacent to one.</p>
<p><b>Shootout Spirit 7, Boot:</b> This dude joins your posse at a Holy Ground or a location adjacent to one. This dude becomes a stud.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Spirit'),
        ];
        $this->Illustrator = 'Ikaan Studio';
        $this->Image = '24209.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 12;
        $this->Value = 'Hearts12';
        $this->Cost = 0;

        $this->resetCard();
    }
}
