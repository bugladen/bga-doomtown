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
use Bga\Games\doomtown\cards\dt2\actions\Action_24015;

class _24015 extends Dude implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24015';
        $this->Title = clienttranslate('Asakichi Cooke');
        $this->Gang = clienttranslate('Anarchists');
        $this->GangCode = 'anarchists';
        $this->GangLetter = 'a';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 15;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon:</b> Discard a card to move one of your other dudes from this location <i>(without booting, even if booted).</i>');
        $this->Flavor = clienttranslate('"My daughter learned her trade in Gomorra. Tombstone will be a walk in the park." - Forster Cooke');
        $this->Keywords = [];
        $this->Illustrator = 'Biagio D\'Alessandro';
        $this->Image = '24015.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 3;
        $this->Value = 'Spades3';
        $this->Cost = 3;
        $this->Bullets = 0;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->Actions = [
            new Action_24015(),
        ];

        $this->resetCard();
    }
}
