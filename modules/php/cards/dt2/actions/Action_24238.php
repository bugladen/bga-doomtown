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
 * Bounty Hunter (_24238):
 * "Noon: A 2-stud Gunslinger token enters play at a wanted dude's location and calls out that dude, who cannot refuse."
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

class Action_24238 extends HandAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Send a Gunslinger to call out a wanted dude');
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
     * Opposing wanted Dudes in play (Bounty > 0), including at their home.
     *
     * WHY opposing (controller != acting player): printed text says "a wanted dude", but a
     * callout against your own dude would seed a same-player shootout. Bass Reeves (_24077)
     * used the same restriction for the same reason.
     * WHY home is legal: DT2e 4.9 card-effect callouts may ignore the Noon "not at their home"
     * restriction. The token enters at that location, so the callout is same-location after spawn.
     * WHY booted marks stay legal: a booted dude can still be called out.
     *
     * @return list<Dude>
     */
    public function getEligibleTargets(int $playerId, Game $game): array
    {
        $targets = [];
        foreach ($game->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId === $playerId) {
                continue;
            }
            if ((int) $dude->Bounty <= 0) {
                continue;
            }
            if (!$game->isValidPlayLocation((string) $dude->Location)) {
                continue;
            }
            $targets[] = $dude;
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
                    '24238',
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
        if ($state === States::HIGH_NOON_24238) {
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
        if ($state !== States::HIGH_NOON_24238) {
            return;
        }

        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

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
            throw new UserException(clienttranslate('Choose an opposing wanted dude to call out'));
        }

        $this->resolveCallOut($game, $playerId, $target);
    }

    /**
     * Spawn the Gunslinger at the mark, issue the callout, skip refuse.
     *
     * WHY stage CALL_OUT_* and jump to SHOOTOUT_BEGIN: Bass Reeves (_24077) already reuses
     * the Noon callout machine. Printed "cannot refuse" is the booted-mark skip, even when
     * the mark is unbooted or at home.
     */
    public function resolveCallOut(Game $game, int $playerId, Dude $mark): void
    {
        $location = (string) $mark->Location;
        $token = $game->spawnGunslingerTokenAtLocation($playerId, $location);

        $game->globals->set(Game::CALL_OUT_LEADER_ID, $token->Id);
        $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);
        $game->globals->set(Game::CALL_OUT_MOVE_LEADER_SOURCE_ID, 0);

        $game->announceCallOutIssued($token, $mark, $playerId);
        $game->notifyAllPlayers(
            'message',
            clienttranslate('${mark_inject_code} cannot refuse this callout'),
            [
                'mark_inject_code' => $mark->getInjectCode(),
            ]
        );

        $game->gamestate->nextState('callOutAccept');
    }
}
