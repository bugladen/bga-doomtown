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
 * Pinned Down (_24236) — Shootout: Target dude must be selected as the first casualty.
 * If they are chosen as a shooter, they get -3 bullets.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\HandAction;

class Action_24236 extends HandAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Pinned Down');
        $this->RequiresLeaderSelected = false;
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

        if ((string) $game->globals->get(Game::SHOOTOUT_LOCATION, '') === '') {
            return false;
        }

        return !empty($this->getTargetDudeIds($game, $playerId));
    }

    /**
     * Any Dude currently in the shootout (either posse) that can be affected by
     * this player's Shootout ability.
     *
     * @return list<int>
     */
    public function getTargetDudeIds(Game $game, int $playerId): array
    {
        $posseIds = array_values(array_unique([
            ...$game->getPosseIds(Game::SHOOTOUT_LEADER_POSSE),
            ...$game->getPosseIds(Game::SHOOTOUT_MARK_POSSE),
        ]));

        $targets = [];
        foreach ($posseIds as $id) {
            $dude = $game->getCardObjectFromDb((int) $id);
            if (!$dude instanceof Dude) {
                continue;
            }
            if (!$game->canOpposingShootoutAbilityAffectDude($dude, $playerId)) {
                continue;
            }
            $targets[] = $dude->Id;
        }

        return $targets;
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $playerId = (int) $game->getActivePlayerId();
        $owner = $this->getOwningCard($game);

        return [
            'targetDudeIds' => $this->getTargetDudeIds($game, $playerId),
            'cardId' => $owner?->Id ?? 0,
            'shootout' => $game->getShootoutClientState(),
        ];
    }

    public function resolveConfirm(Game $game, int $dudeId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if ($owner === null || !$this->isAvailableToPlayer($playerId, $game)) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $eligible = $this->getTargetDudeIds($game, $playerId);
        if ($dudeId <= 0 || !in_array($dudeId, $eligible, true)) {
            throw new UserException(clienttranslate('Choose a Dude in the shootout'));
        }

        $target = $game->getCardObjectFromDb($dudeId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('Choose a Dude in the shootout'));
        }

        $cost = $this->getTotalGhostRockCost($game);
        if ($cost > 0) {
            $game->removeGhostRockFromPlayerStash($playerId, $cost);
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        $game->notifyAllPlayers(
            'actionCardPlayed',
            clienttranslate('${player_name} plays ${card_inject_code}'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_id' => $owner->Id,
                'card_inject_code' => $owner->getInjectCode(),
                'card' => $owner->getPropertyArray($game),
                'cost' => $cost,
            ]
        );

        $game->world->addCardToWorld($owner);
        $worldAction = $owner->getActionById($this->Id);
        if ($worldAction !== null) {
            $worldAction->setUsed($game, true);
        } else {
            $this->setUsed($game, true);
        }
        $game->world->runEvents(true);

        $game->discardPlayedHandAction($owner, $playerId);

        $game->markDudePinnedDown($target);

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${card_inject_code}: ${target_inject_code} must be selected as the first casualty and gets -3 bullets if chosen as a shooter'),
            [
                'card_id' => $owner->Id,
                'card_inject_code' => $owner->getInjectCode(),
                'target_id' => $target->Id,
                'target_inject_code' => $target->getInjectCode(),
            ]
        );

        $game->globals->set(Game::CHOSEN_ACTION, '');
        $game->advanceShootoutPlaysAfterPlay();
    }

    public static function clearCondition24236ByDudeId(Game $game, int $dudeId): void
    {
        if ($dudeId <= 0) {
            return;
        }
        $dude = $game->getCardObjectFromDb($dudeId);
        if (!$dude instanceof Dude || !$dude->hasCondition(Game::PINNED_DOWN_CONDITION)) {
            return;
        }
        $dude->removeCondition(Game::PINNED_DOWN_CONDITION);
        $game->updateCardObjectInDb($dude);
        $game->notifyAllPlayers('condition24236Ended', '', [
            'cardId' => $dude->Id,
            'condition' => Game::PINNED_DOWN_CONDITION,
        ]);
    }
}
