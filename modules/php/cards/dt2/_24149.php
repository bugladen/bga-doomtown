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

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\ActionTrait;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\IHasActions;
use Bga\Games\doomtown\cards\dt2\actions\Action_24149;

class _24149 extends Goods implements IHasActions
{
    use ActionTrait {
        getActionsArray as traitGetActionsArray;
    }

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24149';
        $this->Title = clienttranslate('Bowie Knife');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 149;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>You may attach this card to your dude in a posse <i>(paying all costs)</i> as a Shootout play <i>(even to a booted dude, or at a location you don\'t control.)</i></p>
<p>This dude is a stud. If there is an unbooted non-Melee Weapon in the opposing posse, Bowie Knife provides no bullet bonus and does not make this dude a stud.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Melee'),
            clienttranslate('Weapon'),
        ];
        $this->Illustrator = 'Kamila Szutenberg';
        $this->Image = '24149.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 3;
        $this->Value = 'Hearts3';
        $this->Cost = 1;
        $this->Bullets = 1;
        $this->Influence = null;
        $this->Control = null;
        // WHY printed Bonus: the art is a blue +1. Stud is granted by text, and only
        // while the opposing-gun shutoff is off — see getEffectiveShooter().
        $this->Shooter = clienttranslate('Bonus');

        $this->Actions = [
            new Action_24149(),
        ];

        $this->resetCard();
    }

    public function hasConditionalAttachmentStats(): bool
    {
        return true;
    }

    public function getEffectiveBullets(?Game $game = null): ?int
    {
        if ($this->isSuppressedByOpposingGuns($game)) {
            return 0;
        }

        return $this->Bullets;
    }

    public function getEffectiveShooter(?Game $game = null): string
    {
        if ($this->isSuppressedByOpposingGuns($game)) {
            return $this->Shooter;
        }

        return clienttranslate('Stud');
    }

    /**
     * The attach-from-hand play is only a hover row while the knife is still in hand.
     *
     * @return list<array<string, mixed>>
     */
    public function getActionsArray(Game $game, bool $mustBeAvailable = false): array
    {
        if ($this->isInPlay()) {
            return [];
        }

        return $this->traitGetActionsArray($game, $mustBeAvailable);
    }

    /**
     * Shut off when the controller is in a shootout and the opposing posse has an
     * unbooted Weapon that is not Melee. Outside a shootout there is no opposing posse.
     */
    private function isSuppressedByOpposingGuns(?Game $game): bool
    {
        if ($game === null || !$this->isInPlay()) {
            return false;
        }
        if ((int) $game->globals->get(Game::SHOOTOUT_ACTIVE, 0) !== 1) {
            return false;
        }
        if (!is_callable([$game, 'getOpposingPosseDudeIds']) || !is_callable([$game, 'getGoodsAttachedToDude'])) {
            return false;
        }

        $controllerId = (int) $this->ControllerId;
        if ($controllerId <= 0) {
            return false;
        }

        foreach ($game->getOpposingPosseDudeIds($controllerId) as $dudeId) {
            foreach ($game->getGoodsAttachedToDude((int) $dudeId) as $weapon) {
                if (!$weapon instanceof Goods) {
                    continue;
                }
                if (!$weapon->hasKeyword('Weapon') || $weapon->hasKeyword('Melee')) {
                    continue;
                }
                if ($weapon->Booted) {
                    continue;
                }

                return true;
            }
        }

        return false;
    }
}
