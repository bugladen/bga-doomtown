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
use Bga\Games\doomtown\cards\dt2\actions\Action_24224;

class _24224 extends Action implements IHasActions
{
    use ActionTrait;
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24224';
        $this->Title = clienttranslate('Coachwhip!');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 224;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Cheatin\' Resolution:</b> The cheatin\' player boots one of their dudes. If this is a shootout, the dude is aced instead. If your hand is legal, you choose the target instead.');
        $this->Flavor = clienttranslate('"Beware of snakes in the grass. They might be the kind that bite." - Avie Cline');
        $this->Keywords = [];
        $this->Illustrator = 'Ambrose H. Hoilman';
        $this->Image = '24224.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 4;
        $this->Value = 'Clubs4';
        $this->Cost = 0;

        $this->Actions = [
            new Action_24224(),
        ];

        $this->resetCard();
    }
}
