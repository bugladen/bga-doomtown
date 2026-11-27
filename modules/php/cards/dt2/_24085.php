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
use Bga\Games\doomtown\cards\dt2\actions\Action_24085;

class _24085 extends Dude implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24085';
        $this->Title = clienttranslate('Baker Andrews');
        $this->Gang = clienttranslate('Outlaws');
        $this->GangCode = 'outlaws';
        $this->GangLetter = 'o';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 85;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Resolution:</b> If your hand is cheatin\', give Baker 1 bounty to raise your hand rank by 1.');
        $this->Flavor = clienttranslate('"I said, \'Get your <b>pistol</b> and draw a bead on him!\' Not \'<b>pastels,</b>\' ya\' fool...! Ah, forget it. I can\'t stay mad at you, and it\'ll look nice on the wall." -Frank Bryant');
        $this->Keywords = [];
        $this->Illustrator = 'Drew Baker';
        $this->Image = '24085.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 7;
        $this->Value = 'Spades7';
        $this->Cost = 4;
        $this->Bullets = 2;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->Actions = [
            new Action_24085(),
        ];

        $this->resetCard();
    }

    /**
     * Older serialized dudes (pre-ActionTrait) wake with no Actions — restore
     * the printed Resolution Action so Resolution works without a new game.
     */
    public function __wakeup(): void
    {
        $ref = new \ReflectionProperty($this, 'Actions');
        if (!$ref->isInitialized($this) || $this->Actions === []) {
            $this->Actions = [
                new Action_24085(),
            ];
        }
        if ($this->Id > 0) {
            $this->updateActionOwnerIds($this->Id);
        }
    }
}
