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
use Bga\Games\doomtown\cards\dt2\actions\Action_24160;

class _24160 extends Goods implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24160';
        $this->Title = clienttranslate('Winchester Model 1873');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 160;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout, Boot:</b> Boot this dude to give them +1 bullets and make them a stud.');
        $this->Flavor = clienttranslate('"I\'d much rather deal with maze dragons from a distance." -Smiling Frog');
        $this->Keywords = [
            clienttranslate('Weapon'),
        ];
        $this->Illustrator = 'Biagio D\'Alessandro';
        $this->Image = '24160.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 6;
        $this->Value = 'Hearts6';
        $this->Cost = 1;
        $this->Bullets = 1;
        $this->Influence = null;
        $this->Control = null;
        // WHY: DTDB "Bonus 1" — brass goods bullet adds bullets of the dude's
        // existing stud/draw type; it does not force Draw.
        $this->Shooter = clienttranslate('Bonus');

        $this->Actions = [
            new Action_24160(),
        ];

        $this->resetCard();
    }
}
