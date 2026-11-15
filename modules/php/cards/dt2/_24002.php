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

class _24002 extends Outfit
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24002';
        $this->Title = clienttranslate('House of Many Faiths');
        $this->Gang = clienttranslate('Anarchists');
        $this->GangCode = 'anarchists';
        $this->GangLetter = 'a';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 2;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon, Boot:</b> Shuffle a card from your hand and a card from your discard pile into your deck. Your dude with a Miracle moves to town square, unboots, and gets +1 Influence.');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'Donald Crank';
        $this->Image = '24002.jpg';
        $this->Suit = null;
        $this->Rank = null;
        $this->Value = '';
        $this->Cost = null;
        $this->Production = 3;
        $this->Wealth = 19;

        $this->resetCard();
    }
}
