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
use Bga\Games\doomtown\cards\dt2\actions\Action_24105;

class _24105 extends Deed implements IHasActions
{
    use ActionTrait;

    /**
     * Mid-flow target Dude chosen in highNoon24105 before picking +1 / -1 influence.
     */
    public int $TargetDudeId = 0;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24105';
        $this->Title = clienttranslate('The Mayor\'s Office');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 105;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Controller Noon, Boot:</b> Give +1 or -1 influence to a nearby dude.');
        $this->Flavor = clienttranslate('"I know a thing or two about Mayor Star that will help persuade him to support our cause." -Al Swearengen');
        $this->Keywords = [
            clienttranslate('Private'),
            clienttranslate('Government'),
        ];
        $this->Illustrator = 'Ikaan Studios & Cristian Chihaia';
        $this->Image = '24105.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 1;
        $this->Value = 'Diams1';
        $this->Cost = 4;
        $this->Control = 2;
        $this->Production = 2;

        $this->Actions = [
            new Action_24105(),
        ];

        $this->resetCard();
    }
}
