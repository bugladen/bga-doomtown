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
use Bga\Games\doomtown\cards\dt2\actions\Action_24081;

class _24081 extends Dude implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24081';
        $this->Title = clienttranslate('Lawrence Blackwood');
        $this->Gang = clienttranslate('Outlaws');
        $this->GangCode = 'outlaws';
        $this->GangLetter = 'o';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 81;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon, Boot:</b> If Lawrence is at a deed you do not own, give him 1 control point until he leaves that deed or the end of the turn <i>(whichever occurs first).</i>');
        $this->Flavor = clienttranslate('"He could find no peace until he met the noose." -Clyde Owens');
        $this->Keywords = [];
        $this->Illustrator = 'Larry Wilson';
        $this->Image = '24081.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 3;
        $this->Value = 'Spades3';
        $this->Cost = 3;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->Actions = [
            new Action_24081(),
        ];

        $this->resetCard();
    }
}
