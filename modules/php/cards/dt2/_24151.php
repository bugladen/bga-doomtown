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
use Bga\Games\doomtown\cards\dt2\actions\Action_24151;

class _24151 extends Goods implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24151';
        $this->Title = clienttranslate('Shotgun');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 151;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout, Boot:</b> Ace an opposing dude with value lower than this dude\'s bullet rating.');
        $this->Flavor = clienttranslate('"Messy, sure. But it gets the job done." -Xiong "Wendy" Cheng');
        $this->Keywords = [
            clienttranslate('Weapon'),
        ];
        $this->Illustrator = 'Ikaan Studio';
        $this->Image = '24151.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 3;
        $this->Value = 'Hearts3';
        $this->Cost = 3;
        $this->Bullets = 1;
        $this->Influence = null;
        // WHY: DTDB "Bonus 1" — brass goods bullet adds bullets of the dude's
        // existing stud/draw type; it does not force Draw (demo script / rulebook).
        $this->Shooter = clienttranslate('Bonus');

        $this->Actions = [
            new Action_24151(),
        ];

        $this->resetCard();
    }
}
