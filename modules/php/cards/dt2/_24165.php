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
use Bga\Games\doomtown\cards\dt2\actions\Action_24165;

class _24165 extends Goods implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24165';
        $this->Title = clienttranslate('Quickdraw Handgun');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 165;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Cheatin\' Resolution, Boot:</b> If you have a legal draw hand, exchange draw hands with the cheatin\' player. Your new hand is considered legal.');
        $this->Flavor = clienttranslate('"Don\'t test me." -Seth Bullock');
        $this->Keywords = [
            clienttranslate('Weapon'),
        ];
        $this->Illustrator = 'Ikaan Studio';
        $this->Image = '24165.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 8;
        $this->Value = 'Hearts8';
        $this->Cost = 2;
        $this->Bullets = 1;
        $this->Influence = null;
        $this->Shooter = clienttranslate('Bonus');

        $this->Actions = [
            new Action_24165(),
        ];

        $this->resetCard();
    }
}
