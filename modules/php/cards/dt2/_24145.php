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
use Bga\Games\doomtown\cards\dt2\actions\Action_24145;

class _24145 extends Goods implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24145';
        $this->Title = clienttranslate('La Quema');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 145;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>This dude gets +3 Value.</p>
<p><b>Shootout, Boot:</b> This dude joins your posse <i>(moving if necessary).</i> You may boot an opposing dude.</p>');
        $this->Flavor = clienttranslate('"Rumors say one day El Grajo will return." -Jacqueline Isham');
        $this->Keywords = [
            clienttranslate('Mystical'),
            clienttranslate('Horse'),
        ];
        $this->Illustrator = 'Vlad Riccan';
        $this->Image = '24145.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 1;
        $this->Value = 'Hearts1';
        $this->Cost = 3;
        $this->Bullets = 1;
        $this->Influence = null;
        // WHY: DTDB "Bonus 1" — brass goods bullet adds bullets of the dude's
        // existing stud/draw type; it does not force Draw.
        $this->Shooter = clienttranslate('Bonus');

        $this->Actions = [
            new Action_24145(),
        ];

        $this->resetCard();
    }

    public function getHostValueBonus(): int
    {
        return 3;
    }
}
