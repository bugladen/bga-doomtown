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
 * Ike Clanton — Noon, Boot: give a deed Rowdy until after the next Production phase.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24079;

class Action_24079 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Make a deed Rowdy');
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24079) {
            return false;
        }
        if ($owner->Booted) {
            return false;
        }

        return $this->getEligibleDeeds($game) !== [];
    }

    /**
     * Any deed currently in play (street / Out of Town).
     *
     * @return list<Deed>
     */
    public function getEligibleDeeds(Game $game): array
    {
        return $game->getAllInPlayDeeds();
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state === States::HIGH_NOON_24079) {
            $owner = $this->getOwningCard($game);
            $args['dudeId'] = $owner instanceof _24079 ? $owner->Id : 0;
            $args['actinDeedIds'] = array_values(array_map(
                static fn(Deed $deed) => $deed->Id,
                $this->getEligibleDeeds($game)
            ));
        }

        return $args;
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromActionWithId($game, $state, $stateName, $id);

        if ($state === States::HIGH_NOON_24079) {
            $this->resolveNoonBoot($game, $id);
        }
    }

    /**
     * Boot Ike and stamp Rowdy on the chosen deed until after next Production.
     */
    public function resolveNoonBoot(Game $game, int $deedId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24079 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($deedId <= 0) {
            throw new UserException(clienttranslate('Choose a deed'));
        }

        // WHY: Gate on the eligible set before DB load — bogus ids must not hit getCardObjectFromDb.
        $eligibleIds = array_map(static fn(Deed $d) => $d->Id, $this->getEligibleDeeds($game));
        if (!in_array($deedId, $eligibleIds, true)) {
            throw new UserException(clienttranslate('That deed is not in play'));
        }

        $deed = $game->getCardObjectFromDb($deedId);
        if (!$deed instanceof Deed) {
            throw new UserException(clienttranslate('That is not a deed'));
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} boots ${dude_inject_code}'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'dude_inject_code' => $owner->getInjectCode(),
            ]
        );

        // WHY: Boot cost via events so EventHub notifs stay consistent with outfit Actin'.
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        $owner = $game->getCardObjectFromDb($owner->Id);
        $deed = $game->getCardObjectFromDb($deed->Id);
        if (!$owner instanceof _24079 || !$deed instanceof Deed) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        // WHY: setUsed reads World RAM and writes it back — stale World would wipe Used
        // (same trap as Allie BonusControl / Sloane PendingDudeId).
        $game->world->addCardToWorld($owner);

        $action = $owner->getActionById($this->Id);
        if ($action instanceof self) {
            $action->setUsed($game, true);
        } else {
            $owner->IsUpdated = true;
            $game->updateCardObjectInDb($owner);
        }
        $game->world->runEvents(true);

        $deed = $game->getCardObjectFromDb($deed->Id);
        if (!$deed instanceof Deed) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        self::placeRowdyCondition($game, $deed);

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${deed_inject_code} becomes Rowdy until after the next Production phase'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'deed_inject_code' => $deed->getInjectCode(),
                'deed' => $deed->getPropertyArray($game),
            ]
        );

        // WHY: Switching contest metric can flip controller immediately.
        $game->applyDeedControlCheck($deed->Id);

        $game->advanceHighNoonAfterPlay();
    }

    /**
     * Stamp Rowdy on a deed for hover + board icon (idempotent).
     */
    public static function placeRowdyCondition(Game $game, Deed $deed): void
    {
        if ($deed->hasCondition(Game::ROWDY_CONDITION)) {
            return;
        }
        $deed->addCondition(Game::ROWDY_CONDITION);
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);
        $game->notifyAllPlayers('condition24079Started', '', [
            'cardId' => $deed->Id,
            'deed' => $deed->getPropertyArray($game),
        ]);
    }

    /**
     * Clear temporary Rowdy Condition (idempotent). Does not strip printed Keywords.
     */
    public static function clearRowdyCondition(Game $game, Deed $deed): void
    {
        if (!$deed->hasCondition(Game::ROWDY_CONDITION)) {
            return;
        }
        $deed->removeCondition(Game::ROWDY_CONDITION);
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);
        $game->notifyAllPlayers('condition24079Ended', '', [
            'cardId' => $deed->Id,
            'deed' => $deed->getPropertyArray($game),
        ]);
        // WHY: Losing temporary Rowdy may return control contest to influence.
        $game->applyDeedControlCheck($deed->Id);
    }

    /**
     * Production end: drop every temporary Rowdy Condition still in play.
     *
     * WHY: Framework sweep — Ike may have left play; Condition must still expire.
     */
    public static function clearExpiredRowdyConditions(Game $game): void
    {
        foreach ($game->getAllInPlayDeeds() as $deed) {
            if ($deed->hasCondition(Game::ROWDY_CONDITION)) {
                self::clearRowdyCondition($game, $deed);
            }
        }
    }
}
