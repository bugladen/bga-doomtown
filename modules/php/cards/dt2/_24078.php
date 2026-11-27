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
use Bga\Games\doomtown\cards\dt2\actions\Action_24078;

class _24078 extends Dude implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24078';
        $this->Title = clienttranslate('Allie Hensman');
        $this->Gang = clienttranslate('Outlaws');
        $this->GangCode = 'outlaws';
        $this->GangLetter = 'o';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 78;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon, Boot:</b> If Allie is at the town square, give her 1 permanent control point.');
        $this->Flavor = clienttranslate('"I can\'t believe I agreed with Jonah\'s plan to have me doing this stupid \'good girl\' act again...');
        $this->Keywords = [];
        $this->Illustrator = 'Jonathan Moore';
        $this->Image = '24078.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 1;
        $this->Value = 'Spades1';
        $this->Cost = 2;
        $this->Bullets = 2;
        $this->Influence = 0;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->Actions = [
            new Action_24078(),
        ];

        $this->resetCard();
    }

    /**
     * Older serialized dudes (pre-ActionTrait) wake with no Actions — restore
     * the printed Noon Action so Actin' works without starting a new game.
     */
    public function __wakeup(): void
    {
        $ref = new \ReflectionProperty($this, 'Actions');
        if (!$ref->isInitialized($this) || $this->Actions === []) {
            $this->Actions = [
                new Action_24078(),
            ];
        }
        if ($this->Id > 0) {
            $this->updateActionOwnerIds($this->Id);
        }
    }
}
