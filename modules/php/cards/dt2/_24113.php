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
use Bga\Games\doomtown\cards\dt2\actions\Action_24113;

class _24113 extends Deed implements IHasActions
{
    use ActionTrait;

    /** Wanted Dude chosen during the Controller Noon Action (step 1). */
    public int $TargetDudeId = 0;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24113';
        $this->Title = clienttranslate('B & B Attorneys');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 113;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Controller Noon, Boot:</b> Give a wanted dude 1 bounty, or remove 1 bounty from a wanted dude.');
        $this->Flavor = clienttranslate('"No matter who comes or goes, there\'s no shortage of work." -Johnny Brocklehurst');
        $this->Keywords = [
            clienttranslate('Private'),
        ];
        $this->Illustrator = 'Gabriel Blain';
        $this->Image = '24113.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 4;
        $this->Value = 'Diams4';
        $this->Cost = 2;
        $this->Control = 1;
        $this->Production = 1;

        $this->Actions = [
            new Action_24113(),
        ];

        $this->resetCard();
    }
}
