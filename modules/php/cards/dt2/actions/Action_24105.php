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
 * The Mayor's Office (_24105) — Controller Noon, Boot: Give +1 or -1 influence
 * to a nearby dude.
 * DT2e §4.7: Noon abilities last until the end of the turn (Nightfall).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24105;

class Action_24105 extends CardAction
{
    public const MODE_PLUS = 'plus';
    public const MODE_MINUS = 'minus';

    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Give a nearby dude +1 or -1 influence');
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24105) {
            return false;
        }
        if ($owner->Booted) {
            return false;
        }

        return $this->getEligibleTargets($game) !== [];
    }

    /**
     * Any in-play Dude at this deed or at an adjacent location (any controller).
     *
     * @return list<Dude>
     */
    public function getEligibleTargets(Game $game): array
    {
        $seat = $game->getDeedLocationName($this->OwnerId);
        $targets = [];
        foreach ($game->getAllInPlayDudes() as $dude) {
            if ($dude->Location === $seat || $game->areLocationsAdjacent($seat, $dude->Location)) {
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

        if ($state === States::HIGH_NOON_24105) {
            $args['actinDudeIds'] = array_values(array_map(
                static fn(Dude $dude) => $dude->Id,
                $this->getEligibleTargets($game)
            ));
            $args['deedId'] = $this->OwnerId;
        }

        if ($state === States::HIGH_NOON_24105_MODE) {
            $owner = $this->getOwningCard($game);
            $targetId = $owner instanceof _24105 ? (int) $owner->TargetDudeId : 0;
            $args['targetDudeId'] = $targetId;
            $args['deedId'] = $this->OwnerId;
            $args['influence'] = 0;
            if ($targetId > 0) {
                $target = $game->getCardObjectFromDb($targetId);
                if ($target instanceof Dude) {
                    $args['influence'] = (int) $target->ModifiedInfluence;
                }
            }
        }

        return $args;
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromActionWithId($game, $state, $stateName, $id);

        if ($state === States::HIGH_NOON_24105) {
            $this->resolveSelectTarget($game, $id);
        }
    }

    /**
     * Stash the chosen nearby dude and advance to the +1 / -1 influence choice.
     */
    public function resolveSelectTarget(Game $game, int $dudeId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24105 || (int) $owner->ControllerId !== $playerId) {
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
            throw new UserException(clienttranslate('That Dude is not nearby'));
        }

        $target = $game->getCardObjectFromDb($dudeId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('That Dude is not nearby'));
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
     * Boot the deed and give the stashed nearby dude +1 or -1 influence until Nightfall.
     *
     * @param self::MODE_PLUS|self::MODE_MINUS $mode
     */
    public function resolveInfluenceMode(Game $game, string $mode): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }
        if ($mode !== self::MODE_PLUS && $mode !== self::MODE_MINUS) {
            throw new UserException(clienttranslate('Choose whether to give +1 or -1 influence'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24105 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $targetId = (int) $owner->TargetDudeId;
        if ($targetId <= 0) {
            throw new UserException(clienttranslate('Choose a nearby Dude'));
        }

        $seat = $game->getDeedLocationName($owner->Id);
        $target = $game->getCardObjectFromDb($targetId);
        if (
            !$target instanceof Dude
            || ($target->Location !== $seat && !$game->areLocationsAdjacent($seat, $target->Location))
        ) {
            throw new UserException(clienttranslate('That Dude is not nearby'));
        }

        // WHY eventCheck before boot: Fancy New Hat _24179 vetoes other players'
        // ability reductions. A throw after EventCardBooted would leave the deed booted.
        if ($mode === self::MODE_MINUS) {
            $game->eventCheckAbilityInfluenceReduction($target, $owner->Id, 1);
        }

        // WHY: Boot cost via EventCardBooted only — EventHub already logs
        // "${player_name} boots ${card_inject_code}".
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        $owner = $game->getCardObjectFromDb($owner->Id);
        $target = $game->getCardObjectFromDb($targetId);
        if (!$owner instanceof _24105 || !$target instanceof Dude) {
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

        $delta = $mode === self::MODE_PLUS ? 1 : -1;
        $log = $mode === self::MODE_PLUS
            ? clienttranslate('${deed_inject_code}: ${dude_inject_code} gets +1 influence until Nightfall')
            : clienttranslate('${deed_inject_code}: ${dude_inject_code} gets -1 influence until Nightfall');

        $game->addTurnInfluenceToDude($target, $delta, $owner->Id);
        $game->world->runEvents(true);

        $target = $game->getCardObjectFromDb($targetId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        // WHY message: addTurnInfluenceToDude drains EventCardInfluenceChanged and
        // EventHub sends dudeInfluenceChanged for the badge. This line is the play log.
        $targetControllerId = (int) $target->ControllerId;
        $game->notifyAllPlayers(
            'message',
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
     * Drop TargetDudeId (Back from mode select / abandon mid-flow).
     */
    public function clearTargetDude(Game $game): void
    {
        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24105 || (int) $owner->TargetDudeId <= 0) {
            return;
        }
        $owner->TargetDudeId = 0;
        $owner->IsUpdated = true;
        $game->updateCardObjectInDb($owner);
        $game->world->addCardToWorld($owner);
    }
}
