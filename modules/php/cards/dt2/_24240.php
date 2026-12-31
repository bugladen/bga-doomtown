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

use Bga\Games\doomtown\cards\Action;
use Bga\Games\doomtown\cards\ActionTrait;
use Bga\Games\doomtown\cards\IHasActions;
use Bga\Games\doomtown\cards\dt2\actions\Action_24240;

class _24240 extends Action implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24240';
        $this->Title = clienttranslate('This\'ll Hurt in the Mornin\'');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 240;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Cheatin\' Resolution:</b> Discard one or two cards of your choice in an opponent\'s cheatin\' hand. Replace them with cards drawn from their owner\'s deck. If your hand is legal, then for each card discarded, your opponent must either pay you 1 ghost rock or ace the card.');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'Ikaan Studios';
        $this->Image = '24240.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 8;
        $this->Value = 'Clubs8';
        $this->Cost = 0;

        $this->Actions = [
            new Action_24240(),
        ];

        $this->resetCard();
    }
}
