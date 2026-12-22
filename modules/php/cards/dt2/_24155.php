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
use Bga\Games\doomtown\cards\dt2\actions\Action_24155;

class _24155 extends Goods implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24155';
        $this->Title = clienttranslate('Mustang');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 155;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon, Boot:</b> Move this dude <i>(without booting).</i>');
        $this->Flavor = clienttranslate('"If you\'re ever lost, trust a mustang. He knows the way back." -Jon Longstride');
        $this->Keywords = [
            clienttranslate('Horse'),
        ];
        $this->Illustrator = 'Gabriel Blain';
        $this->Image = '24155.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 5;
        $this->Value = 'Hearts5';
        $this->Cost = 2;
        $this->Bullets = null;
        $this->Influence = null;
        $this->Shooter = '';

        $this->Actions = [
            new Action_24155(),
        ];

        $this->resetCard();
    }
}
