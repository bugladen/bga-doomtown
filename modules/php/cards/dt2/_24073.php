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
use Bga\Games\doomtown\cards\dt2\actions\Action_24073;

class _24073 extends Dude implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24073';
        $this->Title = clienttranslate('Judge Harry Somerset (Exp.1)');
        $this->Gang = clienttranslate('Law Dogs');
        $this->GangCode = 'lawdogs';
        $this->GangLetter = 'l';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 73;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>Harry cannot be in a starting gang.</p>
<p><b>Noon Job, Boot:</b> Mark a wanted dude. A 2-stud Gunslinger token enters play booted and joins your posse. If successful, discard the mark.</p>');
        $this->Flavor = clienttranslate('"I find the defendant guilty as sin."');
        $this->Keywords = [
            clienttranslate('Deputy'),
            clienttranslate('Experienced 1'),
        ];
        $this->Illustrator = 'Mirco Paganessi';
        $this->Image = '24073.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 8;
        $this->Value = 'Spades8';
        $this->Cost = 7;
        $this->Bullets = 1;
        $this->Influence = 3;
        $this->Upkeep = 2;
        $this->Shooter = clienttranslate('Draw');

        $this->Actions = [
            new Action_24073(),
        ];

        $this->resetCard();
    }

    /**
     * DT2e: Harry cannot be in a starting gang (balance errata; also printed on dtdb).
     */
    public function canBeInStartingGang(): bool
    {
        return false;
    }
}
