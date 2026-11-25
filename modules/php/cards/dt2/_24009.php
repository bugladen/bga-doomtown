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
use Bga\Games\doomtown\cards\Outfit;
use Bga\Games\doomtown\cards\dt2\actions\Action_24009;

class _24009 extends Outfit implements IHasActions
{
    use ActionTrait;

    /** Dude id chosen as the bounty target during the Noon Action. */
    public int $TargetDudeId = 0;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24009';
        $this->Title = clienttranslate('Law Dogs');
        $this->Gang = clienttranslate('Law Dogs');
        $this->GangCode = 'lawdogs';
        $this->GangLetter = 'l';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 9;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon, Boot:</b> Boot your dudes with total influence greater than target dude\'s influence to add 1 bounty to that dude.');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'Robin Wouters';
        $this->Image = '24009.jpg';
        $this->Suit = null;
        $this->Rank = null;
        $this->Value = '';
        $this->Cost = null;
        $this->Production = 3;
        $this->Wealth = 19;

        $this->Actions = [
            new Action_24009(),
        ];

        $this->resetCard();
    }

    /**
     * Older serialized outfits (pre-ActionTrait) wake with no Actions — restore
     * the printed Noon Action so Actin' works without starting a new game.
     */
    public function __wakeup(): void
    {
        $ref = new \ReflectionProperty($this, 'Actions');
        if (!$ref->isInitialized($this) || $this->Actions === []) {
            $this->Actions = [
                new Action_24009(),
            ];
        }
        if ($this->Id > 0) {
            $this->updateActionOwnerIds($this->Id);
        }
    }
}
