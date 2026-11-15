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

use Bga\Games\doomtown\cards\Deed;

class _24104 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24104';
        $this->Title = clienttranslate('The Joker\'s Smile');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 104;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>Whenever a joker is aced during lowball, the controller gains 1 ghost rock.</p>
<p><b>Controller Noon, Boot:</b> Discard a joker to gain 1 ghost rock and draw a card.</p>
<p><b>Controller Noon, Boot:</b> Pay 1 ghost rock to move a joker from your Boot Hill to your discard pile.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Private'),
            clienttranslate('Casino'),
            clienttranslate('Saloon'),
        ];
        $this->Illustrator = 'Jose I. Vega';
        $this->Image = '24104.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 1;
        $this->Value = 'Diams1';
        $this->Cost = 1;
        $this->Control = 0;
        $this->Production = 0;

        $this->resetCard();
    }
}
