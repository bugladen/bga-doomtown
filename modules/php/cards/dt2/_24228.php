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

use Bga\Games\doomtown\cards\Action;
use Bga\Games\doomtown\cards\ActionTrait;
use Bga\Games\doomtown\cards\IHasActions;
use Bga\Games\doomtown\cards\dt2\actions\Action_24228;

class _24228 extends Action implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24228';
        $this->Title = clienttranslate('Pistol Whip');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 228;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout:</b> Boot your dude in this posse to send a dude in the other posse home booted. Your dude gets -1 bullets <i>(minimum 0)</i>.');
        $this->Flavor = clienttranslate('"Go on, say \'soon\' again, I dare ya!" - Allie Hensman');
        $this->Keywords = [];
        $this->Illustrator = 'Christopher Wilson';
        $this->Image = '24228.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 5;
        $this->Value = 'Clubs5';
        $this->Cost = 0;

        $this->Actions = [
            new Action_24228(),
        ];

        $this->resetCard();
    }
}
