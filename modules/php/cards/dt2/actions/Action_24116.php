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
 * Charlie's Place — Controller Noon, Boot: Give a dude at this location +2 or -2 bullets.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24116;

class Action_24116 extends CardAction
{
    public const MODE_PLUS = 'plus';
    public const MODE_MINUS = 'minus';

    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Give a dude here +2 or -2 bullets');
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24116) {
            return false;
        }
        if ($owner->Booted) {
            return false;
        }

        return $this->getEligibleTargets($game) !== [];
    }

    /**
     * Any in-play dude standing at this deed's seat (any controller).
     *
     * @return list<Dude>
     */
    public function getEligibleTargets(Game $game): array
    {
        $seat = $game->getDeedLocationName($this->OwnerId);
        $targets = [];
        foreach ($game->getAllInPlayDudes() as $dude) {
            if ($dude->Location === $seat) {
                $targets[] = $dude;
            }
        }

        return $targets;
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state === States::HIGH_NOON_24116) {
            $args['actinDudeIds'] = array_values(array_map(
                static fn(Dude $dude) => $dude->Id,
                $this->getEligibleTargets($game)
            ));
            $args['deedId'] = $this->OwnerId;
        }

        if ($state === States::HIGH_NOON_24116_MODE) {
            $owner = $this->getOwningCard($game);
            $targetId = $owner instanceof _24116 ? (int) $owner->TargetDudeId : 0;
            $args['targetDudeId'] = $targetId;
            $args['deedId'] = $this->OwnerId;
            $args['bullets'] = 0;
            if ($targetId > 0) {
                $target = $game->getCardObjectFromDb($targetId);
                if ($target instanceof Dude) {
                    $args['bullets'] = (int) $target->ModifiedBullets;
                }
            }
        }

        return $args;
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromActionWithId($game, $state, $stateName, $id);

        if ($state === States::HIGH_NOON_24116) {
            $this->resolveSelectTarget($game, $id);
        }
    }

    /**
     * Stash the chosen dude at this location and advance to the +2 / -2 bullets choice.
     */
    public function resolveSelectTarget(Game $game, int $dudeId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24116 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($dudeId <= 0) {
            throw new UserException(clienttranslate('Choose a Dude at this location'));
        }

        $eligibleIds = array_map(
            static fn(Dude $dude) => $dude->Id,
            $this->getEligibleTargets($game)
        );
        if (!in_array($dudeId, $eligibleIds, true)) {
            throw new UserException(clienttranslate('That Dude is not at this location'));
        }

        $target = $game->getCardObjectFromDb($dudeId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('That Dude is not at this location'));
        }

        // WHY: Stash only — Boot happens on mode resolve so Back from step 2 does not
        // leave the deed booted (same mid-flow idea as B & B Attorneys _24113).
        $owner->TargetDudeId = $dudeId;
        $owner->IsUpdated = true;
        $game->updateCardObjectInDb($owner);
        $game->world->addCardToWorld($owner);

        $game->gamestate->nextState('mode');
    }

    /**
     * Boot the deed and give the stashed dude +2 or -2 bullets until Nightfall.
     *
     * @param self::MODE_PLUS|self::MODE_MINUS $mode
     */
    public function resolveBulletsMode(Game $game, string $mode): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }
        if ($mode !== self::MODE_PLUS && $mode !== self::MODE_MINUS) {
            throw new UserException(clienttranslate('Choose whether to give +2 or -2 bullets'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24116 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $targetId = (int) $owner->TargetDudeId;
        if ($targetId <= 0) {
            throw new UserException(clienttranslate('Choose a Dude at this location'));
        }

        $seat = $game->getDeedLocationName($owner->Id);
        $target = $game->getCardObjectFromDb($targetId);
        if (!$target instanceof Dude || $target->Location !== $seat) {
            throw new UserException(clienttranslate('That Dude is not at this location'));
        }

        // WHY: Boot cost via EventCardBooted only — EventHub already logs
        // "${player_name} boots ${card_inject_code}".
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        $owner = $game->getCardObjectFromDb($owner->Id);
        $target = $game->getCardObjectFromDb($targetId);
        if (!$owner instanceof _24116 || !$target instanceof Dude) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $owner->TargetDudeId = 0;
        // WHY: setUsed reads World RAM and writes it back — stale World would wipe Used.
        $game->world->addCardToWorld($owner);
        $action = $owner->getActionById($this->Id);
        if ($action instanceof self) {
            $action->setUsed($game, true);
        } else {
            $owner->IsUpdated = true;
            $game->updateCardObjectInDb($owner);
        }
        $game->world->runEvents(true);

        $target = $game->getCardObjectFromDb($targetId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $delta = $mode === self::MODE_PLUS ? 2 : -2;
        $condition = $mode === self::MODE_PLUS
            ? Game::CHARLIES_PLACE_PLUS_BULLETS_CONDITION
            : Game::CHARLIES_PLACE_MINUS_BULLETS_CONDITION;
        $log = $mode === self::MODE_PLUS
            ? clienttranslate('${deed_inject_code}: ${dude_inject_code} gets +2 bullets until Nightfall')
            : clienttranslate('${deed_inject_code}: ${dude_inject_code} gets -2 bullets until Nightfall');

        self::placeCondition24116($game, $target, $condition);
        $game->addTurnBulletsToDude($target, $delta, $owner->Id);
        $game->world->runEvents(true);

        $target = $game->getCardObjectFromDb($targetId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $targetControllerId = (int) $target->ControllerId;
        $game->notifyAllPlayers(
            'dudeBulletsChanged',
            $log,
            [
                'player_id' => $targetControllerId,
                'player_name' => $game->getPlayerNameById($targetControllerId),
                'deed_inject_code' => $owner->getInjectCode(),
                'dude_inject_code' => $target->getInjectCode(),
                'card_id' => $target->Id,
                'dude' => $target->getPropertyArray($game),
            ]
        );

        $game->advanceHighNoonAfterPlay();
    }

    /**
     * Stamp Charlie's Place ±2 bullets Condition on a Dude and notify clients
     * so hover text updates immediately (7s5s Conditions pattern).
     */
    public static function placeCondition24116(Game $game, Dude $dude, string $condition): void
    {
        if ($dude->hasCondition($condition)) {
            return;
        }
        $dude->addCondition($condition);
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);
        $game->notifyAllPlayers('condition24116Started', '', [
            'cardId' => $dude->Id,
            'condition' => $condition,
        ]);
    }

    /**
     * Clear any Charlie's Place ±2 bullets Condition on a Dude (idempotent).
     */
    public static function clearConditions24116(Game $game, Dude $dude): void
    {
        $hadPlus = $dude->hasCondition(Game::CHARLIES_PLACE_PLUS_BULLETS_CONDITION);
        $hadMinus = $dude->hasCondition(Game::CHARLIES_PLACE_MINUS_BULLETS_CONDITION);
        if (!$hadPlus && !$hadMinus) {
            return;
        }
        if ($hadPlus) {
            $dude->removeCondition(Game::CHARLIES_PLACE_PLUS_BULLETS_CONDITION);
        }
        if ($hadMinus) {
            $dude->removeCondition(Game::CHARLIES_PLACE_MINUS_BULLETS_CONDITION);
        }
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);
        $game->notifyAllPlayers('condition24116Ended', '', [
            'cardId' => $dude->Id,
        ]);
    }

    /**
     * Drop TargetDudeId (Back from mode select / abandon mid-flow).
     */
    public function clearTargetDude(Game $game): void
    {
        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24116 || (int) $owner->TargetDudeId <= 0) {
            return;
        }
        $owner->TargetDudeId = 0;
        $owner->IsUpdated = true;
        $game->updateCardObjectInDb($owner);
        $game->world->addCardToWorld($owner);
    }
}
