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
 * Faithful Hound (_24153) — Shootout, Boot:
 * Target a goods in the opposing posse. Pull. If the pull is lower than the value of the goods,
 * boot it. You may discard Faithful Hound to discard the goods instead.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\Joker;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24153;

class Action_24153 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Faithful Hound');
    }

    public function isShootoutAction(): bool
    {
        return true;
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24153 || $owner->Booted) {
            return false;
        }

        $host = $this->getHostDude($game);
        if ($host === null || (int) $host->ControllerId !== $playerId) {
            return false;
        }
        if (!$game->isDudeInPlayerPosse($host->Id, $playerId)) {
            return false;
        }

        return $this->getOpposingTargetGoodsIds($game, $playerId) !== [];
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);
        $playerId = (int) $game->getActivePlayerId();
        $host = $this->getHostDude($game);

        $args['goodsId'] = $this->OwnerId;
        $args['hostDudeId'] = $host?->Id ?? 0;
        $args['shootout'] = $game->getShootoutClientState();

        if ($state === States::SHOOTOUT_24153) {
            $args['opposingGoodsIds'] = $this->getOpposingTargetGoodsIds($game, $playerId);
        }

        if ($state === States::SHOOTOUT_24153_JOKER) {
            $pullId = (int) $game->globals->get(Game::PULL_CARD_ID, 0);
            $args['pullCardId'] = $pullId;
            $targetId = (int) $game->globals->get(Game::SHOOTOUT_ABILITY_TARGET_ID, 0);
            $target = $targetId > 0 ? $game->getCardObjectFromDb($targetId) : null;
            $args['targetGoodsId'] = $target instanceof Goods ? $target->Id : 0;
            $args['targetValue'] = $target instanceof Goods ? $this->getGoodsValue($target) : 0;
        }

        if ($state === States::SHOOTOUT_24153_CHOICE) {
            $targetId = (int) $game->globals->get(Game::SHOOTOUT_ABILITY_TARGET_ID, 0);
            $target = $targetId > 0 ? $game->getCardObjectFromDb($targetId) : null;
            $args['targetGoodsId'] = $target instanceof Goods ? $target->Id : 0;
            $args['targetValue'] = $target instanceof Goods ? $this->getGoodsValue($target) : 0;
            $args['targetBooted'] = $target instanceof Goods ? (bool) $target->Booted : false;
        }

        return $args;
    }

    /**
     * Confirm opposing goods target: boot Faithful Hound (cost), pull, then evaluate or Joker step.
     */
    public function resolveConfirmTarget(Game $game, int $targetGoodsId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24153 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $host = $this->getHostDude($game);
        if ($host === null || !$game->isDudeInPlayerPosse($host->Id, $playerId)) {
            throw new UserException(clienttranslate('This dude must be in your posse'));
        }

        if (!in_array($targetGoodsId, $this->getOpposingTargetGoodsIds($game, $playerId), true)) {
            throw new UserException(clienttranslate('Choose a goods in the opposing posse'));
        }

        $target = $game->getCardObjectFromDb($targetGoodsId);
        if (!$target instanceof Goods) {
            throw new UserException(clienttranslate('Choose a goods in the opposing posse'));
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        $game->globals->set(Game::SHOOTOUT_ABILITY_TARGET_ID, $targetGoodsId);

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} uses ${card_inject_code} targeting ${target_inject_code}'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_inject_code' => $owner->getInjectCode(),
                'target_inject_code' => $target->getInjectCode(),
            ]
        );

        // WHY: Boot is a printed cost — pay via EventCardBooted before the pull.
        $game->world->buildWorld();
        $game->world->addCardToWorld($owner);
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        // WHY: Log what the pull is for and its target value immediately BEFORE cardPulled
        // so if a Joker is pulled, the player sees the target value right in the game log.
        $targetValue = $this->getGoodsValue($target);
        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} pulls for ${card_inject_code} against ${target_inject_code} (value ${target_value} — needs pull lower than ${target_value})'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_inject_code' => $owner->getInjectCode(),
                'target_inject_code' => $target->getInjectCode(),
                'target_value' => $targetValue,
            ]
        );

        $pull = $game->startPull($playerId);

        if ($pull instanceof Joker) {
            $game->gamestate->nextState('joker');
            return;
        }

        $pullValue = (int) ($pull->Rank ?? 0);
        $this->resolveAfterPull($game, $pullValue);
    }

    /**
     * After a Joker pull: apply chosen value 1–13 and resolve against the target goods' value.
     */
    public function resolveJokerValue(Game $game, int $value): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }
        if ($value < 1 || $value > 13) {
            throw new UserException(clienttranslate('Choose a value from 1 to 13'));
        }

        $pullId = (int) $game->globals->get(Game::PULL_CARD_ID, 0);
        $pull = $pullId > 0 ? $game->getCardObjectFromDb($pullId) : null;
        if (!$pull instanceof Joker) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();
        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} sets the Joker pull to value ${value}'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'value' => $value,
            ]
        );

        $this->resolveAfterPull($game, $value);
    }

    /**
     * Finish the pull and compare against the target goods' value.
     * Strictly lower → prompt Boot vs Discard Faithful Hound; otherwise fail, mark Used, advance.
     */
    public function resolveAfterPull(Game $game, int $pullValue): void
    {
        $playerId = (int) $game->getActivePlayerId();
        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24153) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $targetId = (int) $game->globals->get(Game::SHOOTOUT_ABILITY_TARGET_ID, 0);
        $target = $targetId > 0 ? $game->getCardObjectFromDb($targetId) : null;
        if (!$target instanceof Goods) {
            throw new UserException(clienttranslate('Choose a goods in the opposing posse'));
        }

        $pullId = (int) $game->globals->get(Game::PULL_CARD_ID, 0);
        if ($pullId > 0) {
            $pull = $game->getCardObjectFromDb($pullId);
            if ($pull !== null) {
                $game->finishPull($playerId, $pull);
            }
            $game->globals->set(Game::PULL_CARD_ID, 0);
        }

        $targetValue = $this->getGoodsValue($target);
        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        if ($pullValue < $targetValue) {
            $game->notifyAllPlayers(
                'message',
                clienttranslate('${player_name}\'s pull (${pull_value}) is lower than ${target_inject_code}\'s value (${target_value})'),
                [
                    'player_id' => $playerId,
                    'player_name' => $playerName,
                    'pull_value' => $pullValue,
                    'target_inject_code' => $target->getInjectCode(),
                    'target_value' => $targetValue,
                ]
            );
            $game->gamestate->nextState('choice');
            return;
        }

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name}\'s pull (${pull_value}) is not lower than ${target_inject_code}\'s value (${target_value})'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'pull_value' => $pullValue,
                'target_inject_code' => $target->getInjectCode(),
                'target_value' => $targetValue,
            ]
        );

        $this->markActionUsed($game, $owner->Id);
        $game->globals->set(Game::SHOOTOUT_ABILITY_TARGET_ID, 0);
        $game->advanceShootoutPlaysAfterPlay();
    }

    /**
     * Choice 1: Boot the target goods (keep Faithful Hound in play, booted).
     */
    public function resolveBootTarget(Game $game): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24153 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $targetId = (int) $game->globals->get(Game::SHOOTOUT_ABILITY_TARGET_ID, 0);
        $target = $targetId > 0 ? $game->getCardObjectFromDb($targetId) : null;
        if (!$target instanceof Goods) {
            throw new UserException(clienttranslate('Choose a goods in the opposing posse'));
        }

        if (!$target->Booted) {
            $game->world->buildWorld();
            $game->world->addCardToWorld($target);
            $game->world->queueEvent(
                EventFactory::createCardBootedEvent($playerId, $target->Id, $owner->Id, $this->Id)
            );
            $game->world->runEvents(true);
        } else {
            $game->notifyAllPlayers(
                'message',
                clienttranslate('${target_inject_code} is already booted'),
                [
                    'target_inject_code' => $target->getInjectCode(),
                ]
            );
        }

        $this->markActionUsed($game, $owner->Id);
        $game->globals->set(Game::SHOOTOUT_ABILITY_TARGET_ID, 0);
        $game->advanceShootoutPlaysAfterPlay();
    }

    /**
     * Choice 2: Discard Faithful Hound to discard the target goods instead.
     */
    public function resolveDiscardInstead(Game $game): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24153 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $targetId = (int) $game->globals->get(Game::SHOOTOUT_ABILITY_TARGET_ID, 0);
        $target = $targetId > 0 ? $game->getCardObjectFromDb($targetId) : null;
        if (!$target instanceof Goods) {
            throw new UserException(clienttranslate('Choose a goods in the opposing posse'));
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        $ownerFrom = $owner->Location;
        $targetFrom = $target->Location;
        $ownerOwnerId = $owner->OwnerId > 0 ? $owner->OwnerId : (int) $owner->ControllerId;
        $targetOwnerId = $target->OwnerId > 0 ? $target->OwnerId : (int) $target->ControllerId;

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} discards ${card_inject_code} to discard ${target_inject_code} instead'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_inject_code' => $owner->getInjectCode(),
                'target_inject_code' => $target->getInjectCode(),
            ]
        );

        // WHY: Discard both via EventCardDiscardedFromPlay so EventHub moves each to its
        // owner's discard pile, resets card state, removes the shootout panel attach clone,
        // and refreshes any goods-dependent Deed production (e.g. Long Strides Ranch).
        $game->world->buildWorld();
        $game->world->addCardToWorld($owner);
        $game->world->addCardToWorld($target);
        $game->world->queueEvent(
            EventFactory::createCardDiscardedFromPlayEvent(
                $ownerOwnerId,
                $owner->Id,
                $ownerFrom,
                $owner->Id,
                false
            )
        );
        $game->world->queueEvent(
            EventFactory::createCardDiscardedFromPlayEvent(
                $targetOwnerId,
                $target->Id,
                $targetFrom,
                $owner->Id,
                false
            )
        );
        $game->world->runEvents(true);

        $this->refreshHostDudeAfterAttachmentRemoved($game, $ownerFrom, $owner->Id);
        $this->refreshHostDudeAfterAttachmentRemoved($game, $targetFrom, $target->Id);
        $game->notifyPosseSync();

        $game->globals->set(Game::SHOOTOUT_ABILITY_TARGET_ID, 0);
        $game->advanceShootoutPlaysAfterPlay();
    }

    public function getHostDude(Game $game): ?Dude
    {
        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24153) {
            return null;
        }
        if (preg_match('/^Dude-(\d+)$/', $owner->Location, $m) !== 1) {
            return null;
        }
        $host = $game->getCardObjectFromDb((int) $m[1]);

        return $host instanceof Dude ? $host : null;
    }

    /**
     * All Goods attached to Dudes in the opposing posse (Spells excluded).
     * WHY the host-dude gate: Hiding in the Shadows (_24226) protects "that dude" from
     * opposing Shootout abilities, and the ruling (2026-12-23) extends that to goods attached
     * to the protected dude. Filter by the host here so both the list and the act re-check agree.
     *
     * @return list<int>
     */
    public function getOpposingTargetGoodsIds(Game $game, int $playerId): array
    {
        $ids = [];
        foreach ($game->getOpposingPosseDudeIds($playerId) as $dudeId) {
            $host = $game->getCardObjectFromDb((int) $dudeId);
            if (!$host instanceof Dude || !$game->canOpposingShootoutAbilityAffectDude($host, $playerId)) {
                continue;
            }
            foreach ($game->getCardsAttachedToDude($dudeId) as $attached) {
                if ($attached instanceof Goods) {
                    $ids[] = $attached->Id;
                }
            }
        }

        return $ids;
    }

    private function getGoodsValue(Goods $goods): int
    {
        return $goods->ModifiedValue > 0
            ? (int) $goods->ModifiedValue
            : (int) ($goods->Rank ?? 0);
    }

    private function markActionUsed(Game $game, int $ownerCardId): void
    {
        $game->world->buildWorld();
        $owner = $game->getCardObjectFromDb($ownerCardId);
        if (!$owner instanceof _24153) {
            return;
        }
        $game->world->addCardToWorld($owner);

        $action = $owner->getActionById($this->Id);
        if ($action instanceof self) {
            $action->setUsed($game, true);
        } else {
            $owner->IsUpdated = true;
            $game->updateCardObjectInDb($owner);
        }
        $game->world->runEvents(true);
    }

    private function refreshHostDudeAfterAttachmentRemoved(
        Game $game,
        string $fromLocation,
        int $sourceId
    ): void {
        if (preg_match('/^Dude-(\d+)$/', $fromLocation, $m) !== 1) {
            return;
        }
        $host = $game->getCardObjectFromDb((int) $m[1]);
        if ($host instanceof Dude) {
            $game->refreshDudeAttachmentBonuses($host, $sourceId);
        }
    }
}
