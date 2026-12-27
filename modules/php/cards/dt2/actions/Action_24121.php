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
 * Nickel Night Inn (_24121) — Controller Noon, Boot: Boot a dude with a value of 3
 * or less at a nearby location.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24121;

class Action_24121 extends CardAction
{
    public const MAX_VALUE = 3;

    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Boot a nearby dude of value 3 or less');
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24121) {
            return false;
        }
        if ($owner->Booted) {
            return false;
        }

        return $this->getEligibleTargets($game) !== [];
    }

    /**
     * Unbooted in-play Dudes at this deed or an adjacent location whose value for this
     * Inn's controller is 3 or less. Any controller.
     *
     * WHY skip booted: Boot as an effect cannot turn a card that is already sideways.
     * WHY getValueForCardEffect: "value" is the live card-effect value (location bonuses
     * such as Cattle Market, Tusk +5 only when this controller is opposing the host).
     *
     * @return list<Dude>
     */
    public function getEligibleTargets(Game $game): array
    {
        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24121) {
            return [];
        }

        $seat = $game->getDeedLocationName($owner->Id);
        $controllerId = (int) $owner->ControllerId;

        $targets = [];
        foreach ($game->getAllInPlayDudes() as $dude) {
            if ($dude->Booted) {
                continue;
            }
            if ($dude->Location !== $seat && !$game->areLocationsAdjacent($seat, $dude->Location)) {
                continue;
            }
            if ($dude->getValueForCardEffect($game, $controllerId) > self::MAX_VALUE) {
                continue;
            }
            $targets[] = $dude;
        }

        return $targets;
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state === States::HIGH_NOON_24121) {
            $args['actinDudeIds'] = array_values(array_map(
                static fn(Dude $dude) => $dude->Id,
                $this->getEligibleTargets($game)
            ));
            $args['deedId'] = $this->OwnerId;
        }

        return $args;
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromActionWithId($game, $state, $stateName, $id);

        if ($state === States::HIGH_NOON_24121) {
            $this->resolveBootDude($game, $id);
        }
    }

    /**
     * Boot the deed (cost) and the chosen nearby low-value Dude (effect).
     */
    public function resolveBootDude(Game $game, int $dudeId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24121 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($dudeId <= 0) {
            throw new UserException(clienttranslate('Choose a nearby Dude'));
        }

        $eligibleIds = array_map(
            static fn(Dude $dude) => $dude->Id,
            $this->getEligibleTargets($game)
        );
        if (!in_array($dudeId, $eligibleIds, true)) {
            throw new UserException(clienttranslate('That Dude cannot be booted by this ability'));
        }

        $target = $game->getCardObjectFromDb($dudeId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('That Dude cannot be booted by this ability'));
        }

        // WHY: Boot cost (deed) and boot effect (dude) both go through EventCardBooted so
        // EventHub logs one "boots" line per card — no manual boots message.
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $target->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        // WHY reload after the event drain + find this Action on the reloaded owner: the
        // stale $this would be mutated while World/DB keeps a fresh Action with Used=false
        // (same trap as Clanton Ranch _24114).
        $owner = $game->getCardObjectFromDb($owner->Id);
        if (!$owner instanceof _24121) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $game->world->addCardToWorld($owner);
        $usedAction = $this;
        foreach ($owner->getActions() as $candidate) {
            if ($candidate->Id === $this->Id) {
                $usedAction = $candidate;
                break;
            }
        }
        $usedAction->setUsed($game, true);
        $game->world->runEvents(true);

        $game->advanceHighNoonAfterPlay();
    }
}
