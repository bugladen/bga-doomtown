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
 * Shane & Graves Security (_24118) — Controller Shootout, Boot:
 * A 2-stud Gunslinger token joins your posse at a nearby deed.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24118;

class Action_24118 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Add Gunslinger token to posse');
    }

    public function isShootoutAction(): bool
    {
        return true;
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24118 || $owner->Booted) {
            return false;
        }

        if ((int) $game->globals->get(Game::SHOOTOUT_ACTIVE, 0) !== 1) {
            return false;
        }

        if ($game->getShootoutSideForPlayer($playerId) === null) {
            return false;
        }

        return $this->isShootoutAtNearbyDeed($owner, $game);
    }

    /**
     * "Nearby" = this location or an adjacent location; must be a deed (not Town Square or Home).
     */
    private function isShootoutAtNearbyDeed(_24118 $owner, Game $game): bool
    {
        $shootoutLocation = (string) $game->globals->get(Game::SHOOTOUT_LOCATION, '');
        if (!str_starts_with($shootoutLocation, 'Deed-')) {
            return false;
        }

        $selfLocation = 'Deed-' . $owner->Id;
        return $shootoutLocation === $selfLocation
            || $game->areLocationsAdjacent($selfLocation, $shootoutLocation);
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state === States::SHOOTOUT_24118) {
            $owner = $this->getOwningCard($game);
            $args['deedId'] = $owner instanceof _24118 ? $owner->Id : 0;
            $args['shootout'] = $game->getShootoutClientState();
        }

        return $args;
    }

    /**
     * Confirm: boot Shane & Graves Security and add a 2-stud Gunslinger token to your posse.
     */
    public function resolveConfirm(Game $game): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24118 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($this->Used || $owner->Booted) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ((int) $game->globals->get(Game::SHOOTOUT_ACTIVE, 0) !== 1) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($game->getShootoutSideForPlayer($playerId) === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if (!$this->isShootoutAtNearbyDeed($owner, $game)) {
            throw new UserException(clienttranslate('The shootout must be at a nearby deed'));
        }

        $shootoutLocation = (string) $game->globals->get(Game::SHOOTOUT_LOCATION, '');
        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        // WHY: EventCardBooted + setUsed write World cards to DB. getOwningCard is a fresh
        // DB instance — addCardToWorld($owner) ensures World mutates this exact copy.
        $game->world->buildWorld();
        $game->world->addCardToWorld($owner);

        // Boot cost via world event (no duplicate generic "boots" message notify).
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id)
        );
        $game->world->runEvents(true);

        $token = $game->spawnGunslingerTokenInPosse($playerId, $shootoutLocation);

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} uses ${card_inject_code}: ${token_inject_code} joins the posse'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_inject_code' => $owner->getInjectCode(),
                'token_inject_code' => $token->getInjectCode(),
            ]
        );

        $action = $owner->getActionById($this->Id);
        if ($action instanceof self) {
            $action->setUsed($game, true);
        } else {
            $owner->IsUpdated = true;
            $game->updateCardObjectInDb($owner);
        }
        $game->world->runEvents(true);

        $game->advanceShootoutPlaysAfterPlay();
    }
}
