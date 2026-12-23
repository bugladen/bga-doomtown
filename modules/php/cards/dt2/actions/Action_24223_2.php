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
 * Belligerence (_24223) Ability 2:
 * "Noon, Pay 1 Ghost Rock: Give a dude 1 bounty to unboot them."
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\HandAction;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventActionTriggered;

class Action_24223_2 extends HandAction
{
    public const ABILITY_GR_COST = 1;

    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Pay 1 Ghost Rock: Give a dude 1 bounty to unboot them');
        $this->RequiresLeaderSelected = false;
    }

    public function getTotalGhostRockCost(Game $game): int
    {
        return parent::getTotalGhostRockCost($game) + self::ABILITY_GR_COST;
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        return $this->getEligibleTargets($game) !== [];
    }

    /**
     * Any booted Dude in play (either player's).
     *
     * @return list<Dude>
     */
    public function getEligibleTargets(Game $game): array
    {
        $targets = [];
        foreach ($game->getAllInPlayDudes() as $dude) {
            if ($dude->Booted) {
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
                    '24223_2',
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
        if ($state === States::HIGH_NOON_24223_2) {
            $args['actinDudeIds'] = array_values(array_map(
                static fn (Dude $d): int => $d->Id,
                $this->getEligibleTargets($game)
            ));
        }

        return $args;
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        if ($state !== States::HIGH_NOON_24223_2) {
            return;
        }

        $playerId = (int) $game->getActivePlayerId();
        $owner = $this->getOwningCard($game);
        if ($owner === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $target = null;
        foreach ($this->getEligibleTargets($game) as $candidate) {
            if ($candidate->Id === $id) {
                $target = $candidate;
                break;
            }
        }
        if ($target === null) {
            throw new UserException(clienttranslate('That Dude is not a valid target'));
        }

        $game->addBountyToDude($target, 1, $owner->Id);
        $game->world->queueEvent(EventFactory::createCardUnbootedEvent($playerId, $target->Id));
        $game->world->runEvents(true);

        $target = $game->getCardObjectFromDb($id);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('That Dude is not in play'));
        }

        $targetControllerId = (int) $target->ControllerId;
        $game->notifyAllPlayers(
            'dudeBountyChanged',
            clienttranslate('${card_inject_code}: ${dude_inject_code} gains 1 bounty (bounty: ${bounty})'),
            [
                'player_id' => $targetControllerId,
                'player_name' => $game->getPlayerNameById($targetControllerId),
                'card_inject_code' => $owner->getInjectCode(),
                'dude_inject_code' => $target->getInjectCode(),
                'card_id' => $target->Id,
                'bounty' => $target->Bounty,
                'dude' => $target->getPropertyArray($game),
            ]
        );

        $game->advanceHighNoonAfterPlay();
    }
}
