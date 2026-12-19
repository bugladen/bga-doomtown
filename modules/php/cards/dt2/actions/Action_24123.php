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
 * Hunter Protections (_24123) — Controller Noon, Boot: Boot your dude without a control point
 * at this location. Raise their bounty by 2. They get 1 permanent control point.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24123;

class Action_24123 extends CardAction
{
    public const BOUNTY_GAIN = 2;
    public const CONTROL_GAIN = 1;

    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Boot a dude without a control point here');
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24123) {
            return false;
        }
        if ($owner->Booted) {
            return false;
        }

        return $this->getEligibleTargets($game) !== [];
    }

    /**
     * Your unbooted Dudes standing at this deed's seat that have no control point.
     *
     * WHY ModifiedControl (not printed Control): "without a control point" is the Dude's
     * current CP total, so permanent BonusControl or attachment CP means it already has one.
     * WHY controller (not owner): "your dude" is the Dude controlled by the Actin' player.
     *
     * @return list<Dude>
     */
    public function getEligibleTargets(Game $game): array
    {
        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24123) {
            return [];
        }

        $seat = $game->getDeedLocationName($owner->Id);
        $controllerId = (int) $owner->ControllerId;

        $targets = [];
        foreach ($game->getAllInPlayDudes() as $dude) {
            if ($dude->Location !== $seat) {
                continue;
            }
            if ((int) $dude->ControllerId !== $controllerId) {
                continue;
            }
            if ($dude->Booted) {
                continue;
            }
            if ((int) $dude->ModifiedControl > 0) {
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

        if ($state === States::HIGH_NOON_24123) {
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

        if ($state === States::HIGH_NOON_24123) {
            $this->resolveBootDude($game, $id);
        }
    }

    /**
     * Boot the deed (cost) and the chosen Dude (effect), then raise that Dude's bounty by 2 and
     * grant it 1 permanent control point.
     */
    public function resolveBootDude(Game $game, int $dudeId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24123 || (int) $owner->ControllerId !== $playerId) {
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
        if (!$owner instanceof _24123) {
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

        $target = $game->getCardObjectFromDb($dudeId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('That Dude cannot be booted by this ability'));
        }

        // WHY addBountyToDude (not $dude->Bounty +=): Wanted edge + DudeBountyChanged events.
        $game->addBountyToDude($target, self::BOUNTY_GAIN, $owner->Id);
        $game->world->runEvents(true);

        $target = $game->getCardObjectFromDb($dudeId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('That Dude cannot be booted by this ability'));
        }

        // WHY addBonusControlToDude: permanent CP lives on BonusControl (printed Control untouched),
        // same as Allie _24078 — refresh + EventCardControlChanged + World sync.
        $game->addBonusControlToDude($target, self::CONTROL_GAIN, $owner->Id);
        $game->world->runEvents(true);

        $target = $game->getCardObjectFromDb($dudeId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('That Dude cannot be booted by this ability'));
        }

        $targetControllerId = (int) $target->ControllerId;
        $game->notifyAllPlayers(
            'dudeBountyChanged',
            clienttranslate('${deed_inject_code}: ${dude_inject_code} gains 2 bounty (bounty: ${bounty})'),
            [
                'player_id' => $targetControllerId,
                'player_name' => $game->getPlayerNameById($targetControllerId),
                'deed_inject_code' => $owner->getInjectCode(),
                'dude_inject_code' => $target->getInjectCode(),
                'card_id' => $target->Id,
                'bounty' => $target->Bounty,
                'dude' => $target->getPropertyArray($game),
            ]
        );

        // WHY dudeControlChanged: EventHub does not notify on EventCardControlChanged (only
        // reserved for future hub sync) — the client CP badge and panel totals need this.
        $game->notifyAllPlayers(
            'dudeControlChanged',
            clienttranslate('${deed_inject_code}: ${dude_inject_code} gains a permanent control point'),
            [
                'player_id' => $targetControllerId,
                'player_name' => $game->getPlayerNameById($targetControllerId),
                'deed_inject_code' => $owner->getInjectCode(),
                'dude_inject_code' => $target->getInjectCode(),
                'card_id' => $target->Id,
                'dude' => $target->getPropertyArray($game),
                'control' => $game->getTotalControlForPlayer($targetControllerId),
                'influence' => $game->getTotalInfluenceForPlayer($targetControllerId),
            ]
        );

        $game->advanceHighNoonAfterPlay();
    }
}
