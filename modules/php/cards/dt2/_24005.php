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

class _24005 extends Outfit
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24005';
        $this->Title = clienttranslate('Encroaching Darkness');
        $this->Gang = clienttranslate('Fearmongers');
        $this->GangCode = 'fearmongers';
        $this->GangLetter = 'f';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 5;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>Reduce the cost of the first Abomination you play from your hand each turn by 1.</p>
<p><b>Noon, Boot:</b> Boot your dude to target an opposing dude in their location with lower value. Reduce the target\'s influence by 1. If your dude is an Abomination, reduce the target\'s bullet rating by 1.</p>');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'Quintin Gleim';
        $this->Image = '24005.jpg';
        $this->Suit = null;
        $this->Rank = null;
        $this->Value = '';
        $this->Cost = null;
        $this->Production = 3;
        $this->Wealth = 18;

        $this->resetCard();
    }
}
