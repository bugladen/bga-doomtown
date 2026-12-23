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
 * Belligerence (_24223) Ability 1:
 * "Noon: Give a wanted dude +1 bullets and +1 influence until Noon next turn."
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

class Action_24223_1 extends HandAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Give a wanted dude +1 bullets and +1 influence until Noon next turn');
        $this->RequiresLeaderSelected = false;
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        return $this->getEligibleTargets($game) !== [];
    }

    /**
     * Any wanted Dude in play (either player's).
     *
     * @return list<Dude>
     */
    public function getEligibleTargets(Game $game): array
    {
        $targets = [];
        foreach ($game->getAllInPlayDudes() as $dude) {
            if ($dude->Bounty > 0) {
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
                    '24223_1',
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
        if ($state === States::HIGH_NOON_24223_1) {
            $args['actinDudeIds'] = array_values(array_map(
                static fn (Dude $d): int => $d->Id,
                $this->getEligibleTargets($game)
            ));
        }

        return $args;
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        if ($state !== States::HIGH_NOON_24223_1) {
            return;
        }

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

        $game->addNextNoonBulletsToDude($target, 1, $owner->Id);
        $game->addNextNoonInfluenceToDude($target, 1, $owner->Id);
        $game->world->runEvents(true);

        $target = $game->getCardObjectFromDb($id);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('That Dude is not in play'));
        }

        $targetControllerId = (int) $target->ControllerId;
        $game->notifyAllPlayers(
            'dudeInfluenceChanged',
            clienttranslate('${card_inject_code}: ${dude_inject_code} gets +1 bullets and +1 influence until Noon next turn'),
            [
                'player_id' => $targetControllerId,
                'player_name' => $game->getPlayerNameById($targetControllerId),
                'card_inject_code' => $owner->getInjectCode(),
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
