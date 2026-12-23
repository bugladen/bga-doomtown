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

use Bga\Games\doomtown\cards\ActionTrait;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\IHasActions;
use Bga\Games\doomtown\cards\dt2\actions\Action_24163;

class _24163 extends Goods implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24163';
        $this->Title = clienttranslate('Pinto');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 163;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout, Boot:</b> This dude joins your posse <i>(without booting, and even if booted).</i>');
        $this->Flavor = clienttranslate('"No, no, no, I said PINTO not PEDRO. Did you really think I wanted a steed slower than molasses?" -Vida Azul');
        $this->Keywords = [
            clienttranslate('Horse'),
        ];
        $this->Illustrator = 'Ikaan Studio';
        $this->Image = '24163.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 7;
        $this->Value = 'Hearts7';
        $this->Cost = 2;
        $this->Bullets = null;
        $this->Influence = null;
        $this->Shooter = '';

        $this->Actions = [
            new Action_24163(),
        ];

        $this->resetCard();
    }
}
