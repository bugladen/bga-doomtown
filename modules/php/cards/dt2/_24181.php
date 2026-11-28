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
use Bga\Games\doomtown\cards\IHasActions;
use Bga\Games\doomtown\cards\Spell;
use Bga\Games\doomtown\cards\dt2\actions\Action_24181;

class _24181 extends Spell implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24181';
        $this->Title = clienttranslate('Soul Blast');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 181;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout Hex X, Boot:</b> Target an opposing dude. X is that dude\'s grit. If successful, send them home booted. If successful by 6 or more, ace them instead. If unsuccessful, boot this Huckster.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Hex'),
        ];
        $this->Illustrator = 'Riccardo Rullo';
        $this->Image = '24181.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 1;
        $this->Value = 'Hearts1';
        $this->Cost = 1;

        $this->Actions = [
            new Action_24181(),
        ];

        $this->resetCard();
    }
}
