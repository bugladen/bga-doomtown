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
 * The Sloane Gang — Noon, Boot: boot your dude in Town Square; at Nightfall
 * gain GR per opponent or a permanent control point.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24012;

class Action_24012 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Boot a dude in Town Square');
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24012) {
            return false;
        }
        if ($owner->Booted) {
            return false;
        }

        return $this->getEligibleDudes($game, $playerId) !== [];
    }

    /**
     * Unbooted controlled Dudes already in Town Square.
     *
     * @return list<Dude>
     */
    public function getEligibleDudes(Game $game, int $playerId): array
    {
        $dudes = [];
        foreach ($game->getInPlayDudesForPlayer($playerId) as $dude) {
            if ($dude->Booted) {
                continue;
            }
            if (!$game->isTownSquareLocation($dude->Location)) {
                continue;
            }
            $dudes[] = $dude;
        }

        return $dudes;
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);
        $playerId = (int) $game->getActivePlayerId();

        if ($state === States::HIGH_NOON_24012) {
            $ids = array_map(
                static fn(Dude $dude) => $dude->Id,
                $this->getEligibleDudes($game, $playerId)
            );
            $args['actinDudeIds'] = $ids;
            $args['outfitId'] = $this->OwnerId;
        }

        if ($state === States::NIGHTFALL_BEGIN_24012) {
            $owner = $this->getOwningCard($game);
            $pendingId = $owner instanceof _24012 ? (int) $owner->PendingDudeId : 0;
            $args['pendingDudeId'] = $pendingId;
            $args['canGainControl'] = false;
            $args['ghostRockAmount'] = max(0, count($game->loadPlayersBasicInfos()) - 1);
            if ($pendingId > 0) {
                $dude = $game->getCardObjectFromDb($pendingId);
                if ($dude instanceof Dude) {
                    $args['canGainControl'] = $dude->ModifiedControl <= 0;
                }
            }
        }

        return $args;
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromActionWithId($game, $state, $stateName, $id);

        if ($state === States::HIGH_NOON_24012) {
            $this->resolveNoonBoot($game, $id);
        }
    }

    /**
     * Boot outfit + chosen Town Square dude; stash pending for Nightfall.
     */
    public function resolveNoonBoot(Game $game, int $dudeId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24012 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($dudeId <= 0) {
            throw new UserException(clienttranslate('Choose a Dude in Town Square'));
        }

        $dude = $game->getCardObjectFromDb($dudeId);
        if (!$dude instanceof Dude || (int) $dude->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Dude is not yours'));
        }
        if ($dude->Booted) {
            throw new UserException(clienttranslate('That Dude is already booted'));
        }
        if (!$game->isTownSquareLocation($dude->Location)) {
            throw new UserException(clienttranslate('That Dude is not in Town Square'));
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${outfit_inject_code}: ${player_name} boots ${dude_inject_code} in Town Square'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'outfit_inject_code' => $owner->getInjectCode(),
                'dude_inject_code' => $dude->getInjectCode(),
            ]
        );

        // WHY: Boot cost + effect via events so EventHub notifs stay consistent.
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $dude->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        // Re-load after event drain (serialized copies may have been written).
        $owner = $game->getCardObjectFromDb($owner->Id);
        $dude = $game->getCardObjectFromDb($dude->Id);
        if (!$owner instanceof _24012 || !$dude instanceof Dude) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        // WHY: PendingDudeId before setUsed so one DB write carries both; setUsed
        // queues actionUsed for hover strikethrough (drain before advancing Noon).
        $owner->PendingDudeId = $dude->Id;
        $game->world->addCardToWorld($owner);
        $action = $owner->getActionById($this->Id);
        if ($action instanceof self) {
            $action->setUsed($game, true);
        } else {
            $owner->IsUpdated = true;
            $game->updateCardObjectInDb($owner);
        }
        $game->world->runEvents(true);

        // WHY: Condition stamp so hover shows which Dude is waiting on Nightfall
        // (PendingDudeId lives on the outfit — clients never see it).
        $dude = $game->getCardObjectFromDb($dude->Id);
        if ($dude instanceof Dude) {
            self::placeCondition24012($game, $dude);
        }

        $game->advanceHighNoonAfterPlay();
    }

    /**
     * Stamp the Dude for hover until Nightfall clears PendingDudeId.
     */
    public static function placeCondition24012(Game $game, Dude $dude): void
    {
        if ($dude->hasCondition(Game::SLOANE_GANG_CONDITION)) {
            return;
        }
        $dude->addCondition(Game::SLOANE_GANG_CONDITION);
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);
        $game->notifyAllPlayers('condition24012Started', '', [
            'cardId' => $dude->Id,
        ]);
    }

    /**
     * Clear the Nightfall-pending Condition (idempotent).
     */
    public static function clearCondition24012(Game $game, Dude $dude): void
    {
        if (!$dude->hasCondition(Game::SLOANE_GANG_CONDITION)) {
            return;
        }
        $dude->removeCondition(Game::SLOANE_GANG_CONDITION);
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);
        $game->notifyAllPlayers('condition24012Ended', '', [
            'cardId' => $dude->Id,
        ]);
    }

    /**
     * Clear Condition on the pending Dude if still loadable.
     */
    public static function clearCondition24012ByDudeId(Game $game, int $dudeId): void
    {
        if ($dudeId <= 0) {
            return;
        }
        try {
            $dude = $game->getCardObjectFromDb($dudeId);
        } catch (\Throwable) {
            return;
        }
        if ($dude instanceof Dude) {
            self::clearCondition24012($game, $dude);
        }
    }

    /**
     * Nightfall reward: ghost rock equal to other players at the table.
     */
    public function resolveGhostRockReward(Game $game): void
    {
        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24012) {
            return;
        }

        $playerId = (int) $owner->ControllerId;
        $pendingId = (int) $owner->PendingDudeId;
        self::clearCondition24012ByDudeId($game, $pendingId);
        $owner->PendingDudeId = 0;
        $owner->IsUpdated = true;
        $game->updateCardObjectInDb($owner);
        $game->world->addCardToWorld($owner);

        $amount = max(0, count($game->loadPlayersBasicInfos()) - 1);
        if ($amount <= 0) {
            return;
        }

        $stash = $game->addGhostRockToStash($playerId, $amount);
        $dudeInject = '';
        if ($pendingId > 0) {
            try {
                $dude = $game->getCardObjectFromDb($pendingId);
                if ($dude instanceof Dude) {
                    $dudeInject = $dude->getInjectCode();
                }
            } catch (\Throwable) {
                // Dude may have left play; still pay GR for surviving the day in TS.
            }
        }

        // WHY: outfit_id lets the client fly GR from The Sloane Gang into Stash.
        $game->notifyAllPlayers(
            'stash',
            clienttranslate('${outfit_inject_code}: ${player_name} gains ${amount} Ghost Rock (Stash: ${stash})'),
            [
                'player_id' => $playerId,
                'player_name' => $game->getPlayerNameById($playerId),
                'outfit_inject_code' => $owner->getInjectCode(),
                'dude_inject_code' => $dudeInject,
                'amount' => $amount,
                'outfit_id' => $owner->Id,
                'stash' => $stash,
            ]
        );
    }

    /**
     * Nightfall reward: permanent control point on the pending dude.
     */
    public function resolveControlPointReward(Game $game): void
    {
        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24012) {
            return;
        }

        $playerId = (int) $owner->ControllerId;
        $pendingId = (int) $owner->PendingDudeId;
        self::clearCondition24012ByDudeId($game, $pendingId);
        $owner->PendingDudeId = 0;
        $owner->IsUpdated = true;
        $game->updateCardObjectInDb($owner);
        $game->world->addCardToWorld($owner);

        if ($pendingId <= 0) {
            throw new UserException(clienttranslate('No Dude is waiting for a Sloane Gang reward'));
        }

        $dude = $game->getCardObjectFromDb($pendingId);
        if (!$dude instanceof Dude || (int) $dude->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Dude is not available'));
        }
        if (!$game->isTownSquareLocation($dude->Location)) {
            throw new UserException(clienttranslate('That Dude is not in Town Square'));
        }
        if ($dude->ModifiedControl > 0) {
            throw new UserException(clienttranslate('That Dude already has a control point'));
        }

        // addBonusControlToDude: refresh + EventCardControlChanged + World sync.
        $game->addBonusControlToDude($dude, 1, $owner->Id);
        $game->world->runEvents(true);

        // WHY: Client needs dude props for the CP badge plus panel Control / Influence totals
        // (CP can unlock continuous influence — Miranda _24082).
        $dude = $game->getCardObjectFromDb($dude->Id);
        if (!$dude instanceof Dude) {
            throw new UserException(clienttranslate('That Dude is not available'));
        }
        $control = $game->getTotalControlForPlayer($playerId);
        $game->notifyAllPlayers(
            'dudeControlChanged',
            clienttranslate('${outfit_inject_code}: ${dude_inject_code} gains a permanent control point'),
            [
                'player_id' => $playerId,
                'player_name' => $game->getPlayerNameById($playerId),
                'outfit_inject_code' => $owner->getInjectCode(),
                'dude_inject_code' => $dude->getInjectCode(),
                'card_id' => $dude->Id,
                'dude' => $dude->getPropertyArray($game),
                'control' => $control,
                'influence' => $game->getTotalInfluenceForPlayer($playerId),
            ]
        );
    }

}
