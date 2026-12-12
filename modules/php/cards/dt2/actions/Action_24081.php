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
 * Lawrence Blackwood — Noon, Boot: if he is at a deed you do not own, give him 1 control
 * point until he leaves that deed or the end of the turn (whichever occurs first).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24081;

class Action_24081 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Gain a temporary control point');
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24081) {
            return false;
        }
        if ($owner->Booted) {
            return false;
        }

        return $this->getForeignDeedId($game, $owner, $playerId) !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state === States::HIGH_NOON_24081) {
            $owner = $this->getOwningCard($game);
            $args['dudeId'] = $owner instanceof _24081 ? $owner->Id : 0;
        }

        return $args;
    }

    /**
     * Deed id Lawrence stands at when the controller does not own it, else null.
     *
     * WHY OwnerId (not ControllerId): the text says "a deed you do not own". A deed you own
     * but an opponent controls (or the reverse) is decided by ownership alone, and the
     * rulebook keeps owner and controller distinct. Town Square / homes are not deeds.
     */
    private function getForeignDeedId(Game $game, _24081 $owner, int $playerId): ?int
    {
        $deedId = $game->parseDeedIdFromLocation($owner->Location);
        if ($deedId === null) {
            return null;
        }
        $deed = $game->getCardObjectFromDb($deedId);
        if (!$deed instanceof Deed) {
            return null;
        }
        if ((int) $deed->OwnerId === $playerId) {
            return null;
        }

        return $deedId;
    }

    /**
     * Boot Lawrence and give him 1 control point until he leaves this deed or Nightfall.
     */
    public function resolveNoonBoot(Game $game): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24081 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        // WHY: Gate on Deck-synced Location — World RAM alone can be stale after moves.
        $deedId = $this->getForeignDeedId($game, $owner, $playerId);
        if ($deedId === null) {
            throw new UserException(clienttranslate('Lawrence Blackwood must be at a deed you do not own'));
        }
        $deed = $game->getCardObjectFromDb($deedId);
        if (!$deed instanceof Deed) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $deedLocation = $owner->Location;

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} boots ${dude_inject_code} at ${deed_inject_code}'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'dude_inject_code' => $owner->getInjectCode(),
                'deed_inject_code' => $deed->getInjectCode(),
            ]
        );

        // WHY: Boot cost via events so EventHub notifs stay consistent with outfit Actin'.
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        $owner = $game->getCardObjectFromDb($owner->Id);
        if (!$owner instanceof _24081) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        // WHY: TurnControl (not BonusControl) — the bonus is temporary. It is bound to the
        // deed seat so Game::moveCard drops it the moment Lawrence leaves, and Nightfall
        // sweeps it otherwise. Printed Control stays untouched.
        $owner->TurnControl += 1;
        $owner->TurnControlLocation = $deedLocation;
        $game->refreshDudeAttachmentBonuses($owner);
        // WHY: setUsed reads World RAM and writes it back — stale World would wipe TurnControl
        // (same trap as Allie BonusControl).
        $game->world->addCardToWorld($owner);

        $action = $owner->getActionById($this->Id);
        if ($action instanceof self) {
            $action->setUsed($game, true);
        } else {
            $owner->IsUpdated = true;
            $game->updateCardObjectInDb($owner);
        }
        $game->world->runEvents(true);

        $owner = $game->getCardObjectFromDb($owner->Id);
        if (!$owner instanceof _24081) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $game->notifyAllPlayers(
            'dudeControlChanged',
            clienttranslate('${dude_inject_code} gains a control point until he leaves ${deed_inject_code} or the end of the turn'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'dude_inject_code' => $owner->getInjectCode(),
                'deed_inject_code' => $deed->getInjectCode(),
                'card_id' => $owner->Id,
                'dude' => $owner->getPropertyArray($game),
                'control' => $game->getTotalControlForPlayer($playerId),
                'influence' => $game->getTotalInfluenceForPlayer($playerId),
            ]
        );

        $game->advanceHighNoonAfterPlay();
    }
}
