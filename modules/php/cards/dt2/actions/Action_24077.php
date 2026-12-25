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
 * Bass Reeves (_24077) — Noon: If Bass is unbooted, call out or boot a nearby wanted dude.
 * If a call out is accepted by a dude at an adjacent location, boot Bass and move him to that location.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24077;

class Action_24077 extends CardAction
{
    public const MODE_CALL_OUT = 'callOut';
    public const MODE_BOOT = 'boot';

    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Call out or boot a nearby wanted dude');
    }

    /**
     * WHY no Boot cost: the printed timing is "Noon:", so Bass only boots when an adjacent
     * callout is accepted. The "If Bass is unbooted" clause is a gate, checked here.
     */
    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getBassOwner($game);
        if ($owner === null || $owner->Booted || !$game->isValidPlayLocation((string) $owner->Location)) {
            return false;
        }

        return $this->getCallOutTargetIds($game) !== [] || $this->getBootTargetIds($game) !== [];
    }

    /**
     * Opposing wanted dudes (Bounty > 0) at Bass's location or an adjacent one.
     *
     * WHY "nearby" = same or adjacent: card-effect callouts may ignore the Noon same-location
     * rule (rulebook 4.9 "Callouts & Card Effects"), and the printed text names an adjacent accept.
     * WHY opposing only (controller != Bass's controller): user ruling — even though the printed
     * text omits "opposing", targeting friendly dudes with call out or boot does not make sense.
     *
     * @return list<Dude>
     */
    public function getNearbyWantedDudes(Game $game, _24077 $owner): array
    {
        $from = (string) $owner->Location;
        $ownerControllerId = (int) $owner->ControllerId;
        $found = [];
        foreach ($game->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId === $ownerControllerId || (int) $dude->Bounty <= 0) {
                continue;
            }
            if ($dude->Location !== $from && !$game->areLocationsAdjacent($from, (string) $dude->Location)) {
                continue;
            }
            $found[] = $dude;
        }

        return $found;
    }

    /**
     * Nearby opposing wanted dudes. A booted mark may be called out (it
     * simply cannot refuse), and a card-effect callout may target a mark at their home.
     *
     * WHY controller (not owner): "opposing" is controller-based (.cursor/rules/opposing-keyword.mdc).
     *
     * @return list<int>
     */
    public function getCallOutTargetIds(Game $game): array
    {
        $owner = $this->getBassOwner($game);
        if ($owner === null || $owner->Booted) {
            return [];
        }

        $ids = [];
        foreach ($this->getNearbyWantedDudes($game, $owner) as $dude) {
            $ids[] = (int) $dude->Id;
        }

        return $ids;
    }

    /**
     * Nearby opposing unbooted wanted dudes.
     *
     * @return list<int>
     */
    public function getBootTargetIds(Game $game): array
    {
        $owner = $this->getBassOwner($game);
        if ($owner === null || $owner->Booted) {
            return [];
        }

        $ids = [];
        foreach ($this->getNearbyWantedDudes($game, $owner) as $dude) {
            if ($dude->Booted) {
                continue;
            }
            $ids[] = (int) $dude->Id;
        }

        return $ids;
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);
        if ($state !== States::HIGH_NOON_24077) {
            return $args;
        }

        $owner = $this->getBassOwner($game);
        $args['sourceId'] = $owner !== null ? (int) $owner->Id : 0;
        $args['callOutDudeIds'] = $this->getCallOutTargetIds($game);
        $args['bootDudeIds'] = $this->getBootTargetIds($game);
        $args['actinDudeIds'] = array_values(array_unique(array_merge(
            $args['callOutDudeIds'],
            $args['bootDudeIds']
        )));

        return $args;
    }

    /**
     * Noon, boot a nearby wanted dude. Bass does not boot to resolve.
     */
    public function resolveBoot(Game $game, int $dudeId): void
    {
        $playerId = $this->assertActingPlayer($game);
        $owner = $this->getBassOwner($game);
        if ($owner === null || (int) $owner->ControllerId !== $playerId || !$owner->isInPlay() || $owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if (!in_array($dudeId, $this->getBootTargetIds($game), true)) {
            throw new UserException(clienttranslate('Choose a nearby unbooted wanted dude to boot'));
        }

        $target = $game->getCardObjectFromDb($dudeId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('That Dude cannot be booted by this ability'));
        }

        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $target->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        $this->markAbilityUsed($game, $owner);
        $game->advanceHighNoonAfterPlay();
    }

    /**
     * Noon, call out a nearby wanted opponent dude (card-effect callout, DT2e 4.9 shape).
     *
     * WHY stage the callout in the shared CALL_OUT_* globals: the respond and accept states
     * (and their Argument builders) and stShootoutBegin are the same ones Noon callouts use,
     * so refusal, booted auto-accept, and shootout seeding all behave identically.
     * WHY the move flag only for an adjacent mark: printed text boots and moves Bass only when
     * the accepting dude is at an adjacent location. A same-location callout leaves Bass as is.
     */
    public function resolveCallOut(Game $game, int $markId): void
    {
        $playerId = $this->assertActingPlayer($game);
        $owner = $this->getBassOwner($game);
        if ($owner === null || (int) $owner->ControllerId !== $playerId || !$owner->isInPlay() || $owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if (!in_array($markId, $this->getCallOutTargetIds($game), true)) {
            throw new UserException(clienttranslate('Choose a nearby opposing wanted dude to call out'));
        }

        $mark = $game->getCardObjectFromDb($markId);
        if (!$mark instanceof Dude) {
            throw new UserException(clienttranslate('That Dude is not a legal mark'));
        }

        $moveLeaderOnAccept = (string) $mark->Location !== (string) $owner->Location;
        $owner = $this->markAbilityUsed($game, $owner);

        $game->globals->set(Game::CALL_OUT_LEADER_ID, $owner->Id);
        $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);
        $game->globals->set(Game::CALL_OUT_MOVE_LEADER_SOURCE_ID, $moveLeaderOnAccept ? $owner->Id : 0);

        $game->announceCallOutIssued($owner, $mark, $playerId);

        // WHY: a booted mark cannot refuse, so the callout goes straight to the shootout.
        if ($mark->Booted) {
            $game->gamestate->nextState('callOutAccept');
            return;
        }

        $markControllerId = (int) $mark->ControllerId;
        $game->gamestate->changeActivePlayer($markControllerId);
        $game->giveExtraTime($markControllerId);
        $game->gamestate->nextState('callOutRespond');
    }

    private function getBassOwner(Game $game): ?_24077
    {
        $owner = $this->getOwningCard($game);

        return $owner instanceof _24077 ? $owner : null;
    }

    private function assertActingPlayer(Game $game): int
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        return $playerId;
    }

    /**
     * Reload Bass and mark this Noon Action Used. Reload first: the event drain may have written
     * a newer copy, and setUsed() writes back whatever the World holds (create-dude wipe trap).
     */
    private function markAbilityUsed(Game $game, _24077 $owner): _24077
    {
        $fresh = $game->getCardObjectFromDb($owner->Id);
        if (!$fresh instanceof _24077) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $game->world->buildWorld();
        $game->world->addCardToWorld($fresh);
        $action = $fresh->getActionById($this->Id);
        if ($action instanceof self) {
            $action->setUsed($game, true);
        }
        $game->world->runEvents(true);

        return $fresh;
    }
}
