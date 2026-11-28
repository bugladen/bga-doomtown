<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * Printed Action on a card in play (7s5s CardAction pattern).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\actions;

use Bga\Games\doomtown\cards\CardAbilityTrait;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventNightfallRefresh;

abstract class CardAction extends Action
{
    use CardAbilityTrait;

    public function __construct()
    {
        parent::__construct();
        $this->initializeAbility();
    }

    /**
     * Printed Resolution Actions (shootout Resolution window). Noon Actin'
     * scanners skip these so they never appear during High Noon.
     */
    public function isResolutionAction(): bool
    {
        return false;
    }

    /**
     * Printed Shootout Actions (shootout Plays window). Noon / Resolution
     * scanners skip these so they never appear outside Shootout plays.
     */
    public function isShootoutAction(): bool
    {
        return false;
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if ($owner === null) {
            return false;
        }

        if ((int) $owner->ControllerId !== $playerId) {
            return false;
        }

        return !$this->Used;
    }

    public function handleEvent(Event $event): void
    {
        parent::handleEvent($event);

        // WHY: DT2e §6 Nightfall refreshes abilities so they can be used again.
        if ($event instanceof EventNightfallRefresh) {
            $owner = $this->getOwningCard($event->world->game);
            if ($owner === null || (int) $owner->ControllerId !== (int) $event->playerId) {
                return;
            }
            if ($this->Used) {
                $this->setUsed($event->world->game, false);
            }
        }
    }
}
