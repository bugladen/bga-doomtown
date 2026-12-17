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
 * B & B Attorneys — Controller Noon, Boot: give a wanted dude 1 bounty,
 * or remove 1 bounty from a wanted dude.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24113;

class Action_24113 extends CardAction
{
    public const MODE_ADD = 'add';
    public const MODE_REMOVE = 'remove';

    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Adjust a wanted dude\'s bounty');
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24113) {
            return false;
        }
        if ($owner->Booted) {
            return false;
        }

        return $this->getEligibleTargets($game) !== [];
    }

    /**
     * Any in-play Wanted dude (bounty > 0). Card text has no "nearby" / ownership filter.
     *
     * @return list<Dude>
     */
    public function getEligibleTargets(Game $game): array
    {
        $targets = [];
        foreach ($game->getAllInPlayDudes() as $dude) {
            if ((int) $dude->Bounty > 0) {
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

        if ($state === States::HIGH_NOON_24113) {
            $args['actinDudeIds'] = array_values(array_map(
                static fn(Dude $dude) => $dude->Id,
                $this->getEligibleTargets($game)
            ));
            $args['deedId'] = $this->OwnerId;
        }

        if ($state === States::HIGH_NOON_24113_MODE) {
            $owner = $this->getOwningCard($game);
            $targetId = $owner instanceof _24113 ? (int) $owner->TargetDudeId : 0;
            $args['targetDudeId'] = $targetId;
            $args['deedId'] = $this->OwnerId;
            $args['bounty'] = 0;
            if ($targetId > 0) {
                $target = $game->getCardObjectFromDb($targetId);
                if ($target instanceof Dude) {
                    $args['bounty'] = (int) $target->Bounty;
                }
            }
        }

        return $args;
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromActionWithId($game, $state, $stateName, $id);

        if ($state === States::HIGH_NOON_24113) {
            $this->resolveSelectTarget($game, $id);
        }
    }

    /**
     * Stash the Wanted dude and advance to the give/remove choice.
     */
    public function resolveSelectTarget(Game $game, int $dudeId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24113 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($dudeId <= 0) {
            throw new UserException(clienttranslate('Choose a wanted Dude'));
        }

        $eligibleIds = array_map(
            static fn(Dude $dude) => $dude->Id,
            $this->getEligibleTargets($game)
        );
        if (!in_array($dudeId, $eligibleIds, true)) {
            throw new UserException(clienttranslate('That Dude is not wanted'));
        }

        $target = $game->getCardObjectFromDb($dudeId);
        if (!$target instanceof Dude || (int) $target->Bounty <= 0) {
            throw new UserException(clienttranslate('That Dude is not wanted'));
        }

        // WHY: Stash only — Boot happens on mode resolve so Back from step 2 does not
        // leave the deed booted (same mid-flow idea as Law Dogs TargetDudeId).
        $owner->TargetDudeId = $dudeId;
        $owner->IsUpdated = true;
        $game->updateCardObjectInDb($owner);
        $game->world->addCardToWorld($owner);

        $game->gamestate->nextState('mode');
    }

    /**
     * Boot the deed and add or remove 1 bounty on the stashed Wanted dude.
     *
     * @param self::MODE_ADD|self::MODE_REMOVE $mode
     */
    public function resolveBountyMode(Game $game, string $mode): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }
        if ($mode !== self::MODE_ADD && $mode !== self::MODE_REMOVE) {
            throw new UserException(clienttranslate('Choose whether to give or remove bounty'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24113 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $targetId = (int) $owner->TargetDudeId;
        if ($targetId <= 0) {
            throw new UserException(clienttranslate('Choose a wanted Dude'));
        }

        $target = $game->getCardObjectFromDb($targetId);
        if (!$target instanceof Dude || (int) $target->Bounty <= 0) {
            throw new UserException(clienttranslate('That Dude is not wanted'));
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        // WHY: Boot cost via EventCardBooted only — EventHub already logs
        // "${player_name} boots ${card_inject_code}". A prior message notify duplicated it.
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        $owner = $game->getCardObjectFromDb($owner->Id);
        $target = $game->getCardObjectFromDb($targetId);
        if (!$owner instanceof _24113 || !$target instanceof Dude) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $owner->TargetDudeId = 0;
        // WHY: setUsed reads World RAM and writes it back — stale World would wipe Used
        // (same trap as Allie BonusControl / Ike Rowdy).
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

        if ($mode === self::MODE_ADD) {
            $game->addBountyToDude($target, 1, $owner->Id);
            $log = clienttranslate('${deed_inject_code}: ${dude_inject_code} gains 1 bounty (bounty: ${bounty})');
        } else {
            $game->setBountyOnDude($target, (int) $target->Bounty - 1, $owner->Id);
            $log = clienttranslate('${deed_inject_code}: ${dude_inject_code} loses 1 bounty (bounty: ${bounty})');
        }
        // Drain BountyChanged / Wanted edges (hand-cost sync) before the log line.
        $game->world->runEvents(true);

        $target = $game->getCardObjectFromDb($targetId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $game->notifyAllPlayers(
            'dudeBountyChanged',
            $log,
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'deed_inject_code' => $owner->getInjectCode(),
                'dude_inject_code' => $target->getInjectCode(),
                'card_id' => $target->Id,
                'bounty' => $target->Bounty,
                'dude' => $target->getPropertyArray($game),
            ]
        );

        $game->advanceHighNoonAfterPlay();
    }

    /**
     * Drop TargetDudeId (Back from mode select / abandon mid-flow).
     */
    public function clearTargetDude(Game $game): void
    {
        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24113 || (int) $owner->TargetDudeId <= 0) {
            return;
        }
        $owner->TargetDudeId = 0;
        $owner->IsUpdated = true;
        $game->updateCardObjectInDb($owner);
        $game->world->addCardToWorld($owner);
    }
}
