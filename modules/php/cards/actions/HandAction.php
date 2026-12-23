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
 * Printed Action on an Action card in hand (DT2e 4.8; 7s RiskAction shape).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\actions;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\Action as ActionCard;
use Bga\Games\doomtown\cards\Dude;

abstract class HandAction extends CardAction
{
    /**
     * Jobs always pick a leader before pay+trigger; non-Job hand Actions may opt out later.
     */
    public bool $RequiresLeaderSelected = false;

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        // WHY: Skip CardAction's ControllerId-in-play gate — hand Actions use OwnerId
        // and Hand-{id} location instead (DT2e 4.8).
        if ($this->Used) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof ActionCard) {
            return false;
        }
        if ((int) $owner->OwnerId !== $playerId) {
            return false;
        }

        $hand = $game->getPlayerHandName($playerId);
        if ($owner->Location !== $hand) {
            return false;
        }

        $cost = $this->getTotalGhostRockCost($game);
        $stash = $game->getPlayerStash($playerId);
        if ($stash < $cost) {
            return false;
        }

        if ($this->isJob() || $this->RequiresLeaderSelected) {
            if ($game->getJobLeadersForPlayer($playerId) === []) {
                return false;
            }
        }

        return true;
    }

    /**
     * Total Ghost Rock cost to play this hand Action (printed card Cost plus any
     * ability-specific "Pay N Ghost Rock" cost).
     */
    public function getTotalGhostRockCost(Game $game): int
    {
        $owner = $this->getOwningCard($game);
        return $owner !== null ? (int) ($owner->Cost ?? 0) : 0;
    }

    /**
     * Unbooted controlled Dudes that may lead a Job / hand Action.
     *
     * @return list<Dude>
     */
    public function getLeadersForAction(int $playerId, Game $game): array
    {
        return $game->getJobLeadersForPlayer($playerId);
    }

    /**
     * @return array{id: string, sourceId: int, name: string, shortName: string, available: bool, fromHand: bool, cost: int, isJob: bool}
     */
    public function getPropertyArray(Game $game): array
    {
        $props = parent::getPropertyArray($game);
        $props['fromHand'] = true;
        $props['cost'] = $this->getTotalGhostRockCost($game);
        $props['isJob'] = $this->isJob();

        return $props;
    }
}
