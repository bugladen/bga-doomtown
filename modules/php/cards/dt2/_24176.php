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

class _24176 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24176';
        $this->Title = clienttranslate('Bio-Charge Neutralizer');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 176;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>This dude is a stud. This card cannot be traded, and is not affected by other players\' card effects.</p>
<p><b> Noon, Boot, Pull:</b> If the pull is ♣, discard this goods. Otherwise, attach it to another of your dudes at this location.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Gadget 9'),
            clienttranslate('Weapon'),
            clienttranslate('Experimental'),
        ];
        $this->Illustrator = 'Miguel Coronado';
        $this->Image = '24176.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 12;
        $this->Value = 'Hearts12';
        $this->Cost = 2;
        $this->Bullets = 2;
        $this->Influence = null;
        $this->Shooter = clienttranslate('Bonus');

        $this->resetCard();
    }

    public function canBeTraded(): bool
    {
        return false;
    }
}
