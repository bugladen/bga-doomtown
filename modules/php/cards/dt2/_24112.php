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
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\IHasActions;
use Bga\Games\doomtown\cards\dt2\actions\Action_24112;

class _24112 extends Deed implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24112';
        $this->Title = clienttranslate('Yan Li\'s Tailoring');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 112;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Controller Noon, Boot:</b> Give a dude +1 influence.');
        $this->Flavor = clienttranslate('"A good tailor is invaluable. You would not believe the number of times I\'ve had this shirt mended. It still appears impeccable, does it not?" -Alexander Sequoia');
        $this->Keywords = [
            clienttranslate('Private'),
        ];
        $this->Illustrator = 'David Hueso';
        $this->Image = '24112.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 3;
        $this->Value = 'Diams3';
        $this->Cost = 3;
        $this->Control = 1;
        $this->Production = 1;

        $this->Actions = [
            new Action_24112(),
        ];

        $this->resetCard();
    }
}
