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
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\IHasActions;
use Bga\Games\doomtown\cards\dt2\actions\Action_24071;

class _24071 extends Dude implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24071';
        $this->Title = clienttranslate('"Thunder Boy" Nabbe');
        $this->Gang = clienttranslate('Law Dogs');
        $this->GangCode = 'lawdogs';
        $this->GangLetter = 'l';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 71;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout Repeat:</b> If there is a wanted dude in the opposing posse, Nabbe gets a bullet bonus equal to his influence and becomes a stud. You may use this ability once per shootout.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Deputy'),
        ];
        $this->Illustrator = 'David Hammond';
        $this->Image = '24071.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 6;
        $this->Value = 'Spades6';
        $this->Cost = 3;
        $this->Bullets = 2;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Draw');

        $this->Actions = [
            new Action_24071(),
        ];

        $this->resetCard();
    }
}
