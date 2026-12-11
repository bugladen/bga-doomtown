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
 * Law Dogs — Noon, Boot: boot your dudes with total influence greater than
 * the target dude's influence to add 1 bounty to that dude.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24009;

class Action_24009 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Add a bounty');
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24009) {
            return false;
        }
        if ($owner->Booted) {
            return false;
        }

        return $this->getEligibleTargets($game, $playerId) !== [];
    }

    /**
     * In-play dudes whose influence can be exceeded by this player's unbooted dudes.
     *
     * @return list<Dude>
     */
    public function getEligibleTargets(Game $game, int $playerId): array
    {
        $booters = $this->getEligibleBooters($game, $playerId);
        if ($booters === []) {
            return [];
        }
        $bootInfluence = 0;
        foreach ($booters as $booter) {
            $bootInfluence += (int) $booter->ModifiedInfluence;
        }

        $targets = [];
        foreach ($game->getAllInPlayDudes() as $dude) {
            // WHY: Strictly greater than — equal influence cannot place the bounty.
            if ($bootInfluence > (int) $dude->ModifiedInfluence) {
                $targets[] = $dude;
            }
        }

        return $targets;
    }

    /**
     * Unbooted dudes this player can boot as the influence cost.
     *
     * WHY: Skip ModifiedInfluence 0 — booting them cannot help exceed the target.
     *
     * @return list<Dude>
     */
    public function getEligibleBooters(Game $game, int $playerId): array
    {
        $booters = [];
        foreach ($game->getInPlayDudesForPlayer($playerId) as $dude) {
            if ($dude->Booted) {
                continue;
            }
            if ((int) $dude->ModifiedInfluence <= 0) {
                continue;
            }
            $booters[] = $dude;
        }

        return $booters;
    }

    /**
     * Sum of ModifiedInfluence on the player's unbooted in-play dudes.
     */
    public function totalUnbootedInfluence(Game $game, int $playerId): int
    {
        $total = 0;
        foreach ($this->getEligibleBooters($game, $playerId) as $dude) {
            $total += (int) $dude->ModifiedInfluence;
        }

        return $total;
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);
        $playerId = (int) $game->getActivePlayerId();
        $owner = $this->getOwningCard($game);
        $args['outfitId'] = $this->OwnerId;

        if ($state === States::HIGH_NOON_24009) {
            $ids = array_map(
                static fn(Dude $dude) => $dude->Id,
                $this->getEligibleTargets($game, $playerId)
            );
            $args['actinDudeIds'] = array_values($ids);
        }

        if ($state === States::HIGH_NOON_24009_BOOT) {
            $targetId = $owner instanceof _24009 ? (int) $owner->TargetDudeId : 0;
            $targetInfluence = 0;
            if ($targetId > 0) {
                $target = $game->getCardObjectFromDb($targetId);
                if ($target instanceof Dude) {
                    $targetInfluence = (int) $target->ModifiedInfluence;
                }
            }
            $booters = $this->getEligibleBooters($game, $playerId);
            $args['targetDudeId'] = $targetId;
            $args['targetInfluence'] = $targetInfluence;
            $args['booterIds'] = array_values(array_map(
                static fn(Dude $dude) => $dude->Id,
                $booters
            ));
            $args['booterInfluence'] = [];
            foreach ($booters as $dude) {
                $args['booterInfluence'][(string) $dude->Id] = (int) $dude->ModifiedInfluence;
            }
        }

        return $args;
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromActionWithId($game, $state, $stateName, $id);

        if ($state === States::HIGH_NOON_24009) {
            $this->resolveSelectTarget($game, $id);
        }
    }

    /**
     * Stash the target and advance to the booter multi-select.
     */
    public function resolveSelectTarget(Game $game, int $dudeId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24009 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($dudeId <= 0) {
            throw new UserException(clienttranslate('Choose a Dude to put a bounty on'));
        }

        $eligibleIds = array_map(
            static fn(Dude $dude) => $dude->Id,
            $this->getEligibleTargets($game, $playerId)
        );
        if (!in_array($dudeId, $eligibleIds, true)) {
            throw new UserException(clienttranslate('That Dude is not a legal target'));
        }

        $target = $game->getCardObjectFromDb($dudeId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('That Dude is not a legal target'));
        }

        $owner->TargetDudeId = $dudeId;
        $owner->IsUpdated = true;
        $game->updateCardObjectInDb($owner);
        $game->world->addCardToWorld($owner);

        $game->gamestate->nextState('boot');
    }

    /**
     * Boot outfit + chosen dudes; add 1 bounty to the stashed target.
     *
     * @param list<int> $dudeIds
     */
    public function resolveBootDudes(Game $game, array $dudeIds): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24009 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $targetId = (int) $owner->TargetDudeId;
        if ($targetId <= 0) {
            throw new UserException(clienttranslate('Choose a Dude to put a bounty on'));
        }

        $target = $game->getCardObjectFromDb($targetId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('That Dude is not a legal target'));
        }

        $dudeIds = array_values(array_unique(array_filter(
            array_map(static fn($id) => (int) $id, $dudeIds),
            static fn(int $id) => $id > 0
        )));
        if ($dudeIds === []) {
            throw new UserException(clienttranslate('Choose Dudes to boot'));
        }

        $booterById = [];
        foreach ($this->getEligibleBooters($game, $playerId) as $dude) {
            $booterById[$dude->Id] = $dude;
        }

        $selected = [];
        $selectedInfluence = 0;
        foreach ($dudeIds as $id) {
            if (!isset($booterById[$id])) {
                throw new UserException(clienttranslate('That Dude cannot be booted for this Action'));
            }
            $dude = $booterById[$id];
            $selected[] = $dude;
            $selectedInfluence += (int) $dude->ModifiedInfluence;
        }

        $targetInfluence = (int) $target->ModifiedInfluence;
        if ($selectedInfluence <= $targetInfluence) {
            throw new UserException(clienttranslate('Booted Dudes must have more total influence than the target'));
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${outfit_inject_code}: ${player_name} puts a bounty on ${dude_inject_code}'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'outfit_inject_code' => $owner->getInjectCode(),
                'dude_inject_code' => $target->getInjectCode(),
            ]
        );

        // WHY: Boot cost (outfit) + booters via events so EventHub notifs stay consistent.
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        foreach ($selected as $dude) {
            $game->world->queueEvent(
                EventFactory::createCardBootedEvent($playerId, $dude->Id, $owner->Id, $this->Id)
            );
        }
        $game->world->runEvents(true);

        $owner = $game->getCardObjectFromDb($owner->Id);
        $target = $game->getCardObjectFromDb($targetId);
        if (!$owner instanceof _24009 || !$target instanceof Dude) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $owner->TargetDudeId = 0;
        $game->world->addCardToWorld($owner);
        $action = $owner->getActionById($this->Id);
        if ($action instanceof self) {
            $action->setUsed($game, true);
        } else {
            $owner->IsUpdated = true;
            $game->updateCardObjectInDb($owner);
        }
        $game->world->runEvents(true);

        // Rulebook: while a dude has bounty they are wanted; +1 from bank onto the dude.
        $game->addBountyToDude($target, 1, $owner->Id);
        // Drain Became-wanted (hand-cost sync) before the log line / state advance.
        $game->world->runEvents(true);

        $game->notifyAllPlayers(
            'dudeBountyChanged',
            clienttranslate('${outfit_inject_code}: ${dude_inject_code} gains 1 bounty (bounty: ${bounty})'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'outfit_inject_code' => $owner->getInjectCode(),
                'dude_inject_code' => $target->getInjectCode(),
                'card_id' => $target->Id,
                'bounty' => $target->Bounty,
                'dude' => $target->getPropertyArray($game),
            ]
        );

        $game->advanceHighNoonAfterPlay();
    }

    /**
     * Drop TargetDudeId (Back from booter select / abandon mid-flow).
     */
    public function clearTargetDude(Game $game): void
    {
        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24009 || (int) $owner->TargetDudeId <= 0) {
            return;
        }
        $owner->TargetDudeId = 0;
        $owner->IsUpdated = true;
        $game->updateCardObjectInDb($owner);
        $game->world->addCardToWorld($owner);
    }

    /**
     * Minimal booter set for zombie: highest influence first until over target.
     *
     * @return list<int>
     */
    public function pickZombieBooters(Game $game, int $playerId, int $targetInfluence): array
    {
        $booters = $this->getEligibleBooters($game, $playerId);
        usort(
            $booters,
            static fn(Dude $a, Dude $b) => $b->ModifiedInfluence <=> $a->ModifiedInfluence
        );

        $ids = [];
        $sum = 0;
        foreach ($booters as $dude) {
            $ids[] = $dude->Id;
            $sum += (int) $dude->ModifiedInfluence;
            if ($sum > $targetInfluence) {
                return $ids;
            }
        }

        return $sum > $targetInfluence ? $ids : [];
    }
}
