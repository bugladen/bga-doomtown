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
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\IHasActions;
use Bga\Games\doomtown\cards\dt2\actions\Action_24162;
use Bga\Games\doomtown\cards\dt2\actions\Action_24162Cheatin;

class _24162 extends Goods implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24162';
        $this->Title = clienttranslate('LeMat Revolver');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 162;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p><b>Cheatin\' Resolution, Boot:</b> Increase your hand rank by this dude\'s bullet rating.</p>
<p><b>Resolution, Boot:</b> Only use this ability if this dude is a stud and your shooter. While, by including the top card of your discard pile with your draw hand, you have three pairs <i>(of different values)</i>, increase your hand rank by this dude\'s bullet rating.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Weapon'),
        ];
        $this->Illustrator = 'Jonathan Moore';
        $this->Image = '24162.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 7;
        $this->Value = 'Hearts7';
        $this->Cost = 2;
        $this->Bullets = 1;
        $this->Influence = null;
        $this->Shooter = clienttranslate('Bonus');

        $this->Actions = [
            new Action_24162Cheatin(),
            new Action_24162(),
        ];

        $this->resetCard();
    }
}
