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
use Bga\Games\doomtown\cards\dt2\actions\Action_24118;

class _24118 extends Deed implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24118';
        $this->Title = clienttranslate('Shane & Graves Security');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 118;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Controller Shootout, Boot:</b> A 2-stud Gunslinger token joins your posse at a nearby deed.');
        $this->Flavor = clienttranslate('"Graves\' name is never leaving our business. It\'s the least I can do in his memory." -Nathan Shane');
        $this->Keywords = [
            clienttranslate('Private'),
        ];
        $this->Illustrator = 'Vlad Riccan';
        $this->Image = '24118.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 5;
        $this->Value = 'Diams5';
        $this->Cost = 2;
        $this->Control = 1;
        $this->Production = 1;

        $this->Actions = [
            new Action_24118(),
        ];

        $this->resetCard();
    }
}
