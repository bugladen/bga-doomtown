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
use Bga\Games\doomtown\cards\dt2\actions\Action_24153;

class _24153 extends Goods implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24153';
        $this->Title = clienttranslate('Faithful Hound');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 153;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout, Boot:</b> Target a goods in the opposing posse. Pull. If the pull is lower than the value of the goods, boot it. You may discard Faithful Hound to discard the goods instead.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Sidekick'),
        ];
        $this->Illustrator = 'Matthew Sweeney';
        $this->Image = '24153.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 4;
        $this->Value = 'Hearts4';
        $this->Cost = 2;
        $this->Bullets = null;
        $this->Influence = null;
        $this->Shooter = '';

        $this->Actions = [
            new Action_24153(),
        ];

        $this->resetCard();
    }
}
