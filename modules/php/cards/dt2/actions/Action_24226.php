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
 * Hiding in the Shadows (_24226):
 * "Noon: Target one of your dudes. Other players cannot target or affect that dude with Shootout abilities."
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Card;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\HandAction;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventActionTriggered;

class Action_24226 extends HandAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Protect one of your dudes from opposing Shootout abilities');
        $this->RequiresLeaderSelected = false;
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        return $this->getEligibleTargets($playerId, $game) !== [];
    }

    /**
     * Any in-play Dude controlled by $playerId.
     *
     * @return list<Dude>
     */
    public function getEligibleTargets(int $playerId, Game $game): array
    {
        $targets = [];
        foreach ($game->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId === $playerId) {
                $targets[] = $dude;
            }
        }

        return $targets;
    }

    public function handleEvent(Event $event): void
    {
        parent::handleEvent($event);

        if ($event instanceof EventActionTriggered && $event->actionId === $this->Id) {
            $event->world->queueEvent(
                EventFactory::createTransitionEvent(
                    $event->playerId,
                    $event->cardId,
                    '24226',
                    $this->Id
                )
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);
        if ($state === States::HIGH_NOON_24226) {
            $playerId = (int) $game->getActivePlayerId();
            $args['actinDudeIds'] = array_values(array_map(
                static fn (Dude $d): int => $d->Id,
                $this->getEligibleTargets($playerId, $game)
            ));
        }

        return $args;
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        if ($state !== States::HIGH_NOON_24226) {
            return;
        }

        $playerId = (int) $game->getActivePlayerId();
        $owner = $this->getOwningCard($game);
        if ($owner === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $target = null;
        foreach ($this->getEligibleTargets($playerId, $game) as $candidate) {
            if ($candidate->Id === $id) {
                $target = $candidate;
                break;
            }
        }
        if ($target === null) {
            throw new UserException(clienttranslate('That Dude is not a valid target'));
        }

        self::placeCondition24226($game, $target, $owner);

        $game->advanceHighNoonAfterPlay();
    }

    /**
     * Stamp Hiding in the Shadows Condition on a Dude and notify clients
     * so hover text updates immediately (7s5s Conditions pattern).
     */
    public static function placeCondition24226(Game $game, Dude $dude, Card $sourceCard): void
    {
        $condition = Game::HIDING_IN_THE_SHADOWS_CONDITION;
        if (!$dude->hasCondition($condition)) {
            $dude->addCondition($condition);
            $game->updateCardObjectInDb($dude);
            $game->world->addCardToWorld($dude);
        }

        $controllerId = (int) $dude->ControllerId;
        $game->notifyAllPlayers(
            'condition24226Started',
            clienttranslate('${card_inject_code}: Other players cannot target or affect ${dude_inject_code} with Shootout abilities this turn'),
            [
                'player_id' => $controllerId,
                'player_name' => $game->getPlayerNameById($controllerId),
                'cardId' => $dude->Id,
                'condition' => $condition,
                'card_inject_code' => $sourceCard->getInjectCode(),
                'dude_inject_code' => $dude->getInjectCode(),
            ]
        );
    }

    /**
     * Clear Hiding in the Shadows Condition on all Dudes controlled by $playerId at Nightfall.
     */
    public static function clearConditions24226ForPlayer(Game $game, int $playerId): void
    {
        $condition = Game::HIDING_IN_THE_SHADOWS_CONDITION;
        foreach ($game->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId !== $playerId) {
                continue;
            }
            if (!$dude->hasCondition($condition)) {
                continue;
            }
            $dude->removeCondition($condition);
            $game->updateCardObjectInDb($dude);
            $game->world->addCardToWorld($dude);
            $game->notifyAllPlayers('condition24226Ended', '', [
                'cardId' => $dude->Id,
            ]);
        }
    }
}
