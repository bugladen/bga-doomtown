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
use Bga\Games\doomtown\cards\dt2\actions\Action_24094;

class _24094 extends Dude implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24094';
        $this->Title = clienttranslate('Rattler Young \'Un');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 94;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>While Rattler Young \'Un is at a deed, he uses his bullet rating to determine control of the deed instead of his influence.</p>
<p><b>Shootout:</b> If there is only one dude in the opposing posse, Rattler Young \'Un becomes a stud</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Abomination'),
        ];
        $this->Illustrator = 'Wayne Miller';
        $this->Image = '24094.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 4;
        $this->Value = 'Spades4';
        $this->Cost = 4;
        $this->Bullets = 2;
        $this->Influence = 0;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Draw');

        $this->Actions = [
            new Action_24094(),
        ];

        $this->resetCard();
    }

    /**
     * While at a deed — contest loop only sums dudes already at that seat, so the
     * "at a deed" gate is free; opting in here swaps influence → bullets for him alone.
     */
    public function contributesBulletsToDeedControl(): bool
    {
        return true;
    }
}
