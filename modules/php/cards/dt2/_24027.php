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

class _24027 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24027';
        $this->Title = clienttranslate('Arnold Stewart');
        $this->Gang = clienttranslate('Entrepreneurs');
        $this->GangCode = 'entrepreneurs';
        $this->GangLetter = 'e';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 27;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon:</b> Boot Arnold\'s Gadget to discard the top five cards of your deck. If one of those cards was an Out of Town deed, you may boot Arnold to put that card in your hand.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Mad Scientist 1'),
        ];
        $this->Illustrator = 'Riccardo Rullo';
        $this->Image = '24027.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 3;
        $this->Value = 'Spades3';
        $this->Cost = 3;
        $this->Bullets = 0;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
