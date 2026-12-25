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
 * Pistol Whip (_24228) — Shootout: Boot your dude in this posse to send a dude in
 * the other posse home booted. Your dude gets -1 bullets (minimum 0).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\HandAction;
use Bga\Games\doomtown\EventFactory;

class Action_24228 extends HandAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Pistol Whip');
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

        return !empty($this->getOwnEligibleDudeIds($game, $playerId))
            && !empty($this->getOpposingTargetDudeIds($game, $playerId));
    }

    /**
     * Unbooted Dudes controlled by $playerId in $playerId's posse.
     *
     * @return list<int>
     */
    public function getOwnEligibleDudeIds(Game $game, int $playerId): array
    {
        $leaderId = (int) $game->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0);
        $markId = (int) $game->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
        if ($playerId === $leaderId) {
            $posseIds = $game->getPosseIds(Game::SHOOTOUT_LEADER_POSSE);
        } elseif ($playerId === $markId) {
            $posseIds = $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE);
        } else {
            return [];
        }

        $eligible = [];
        foreach ($posseIds as $id) {
            $dude = $game->getCardObjectFromDb((int) $id);
            if (!$dude instanceof Dude) {
                continue;
            }
            if ((int) $dude->ControllerId !== $playerId) {
                continue;
            }
            if ($dude->Booted) {
                continue;
            }
            $eligible[] = $dude->Id;
        }

        return $eligible;
    }

    /**
     * Dudes in the opposing posse that can be targeted/affected by $playerId's Shootout ability.
     *
     * @return list<int>
     */
    public function getOpposingTargetDudeIds(Game $game, int $playerId): array
    {
        $targets = [];
        foreach ($game->getOpposingPosseDudeIds($playerId) as $id) {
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
            'ownDudeIds' => $this->getOwnEligibleDudeIds($game, $playerId),
            'opposingDudeIds' => $this->getOpposingTargetDudeIds($game, $playerId),
            'cardId' => $owner?->Id ?? 0,
            'shootout' => $game->getShootoutClientState(),
        ];
    }

    public function resolveConfirm(Game $game, int $ownDudeId, int $targetDudeId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if ($owner === null || !$this->isAvailableToPlayer($playerId, $game)) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $ownEligible = $this->getOwnEligibleDudeIds($game, $playerId);
        if ($ownDudeId <= 0 || !in_array($ownDudeId, $ownEligible, true)) {
            throw new UserException(clienttranslate('Choose an unbooted Dude in your posse'));
        }

        $opposingEligible = $this->getOpposingTargetDudeIds($game, $playerId);
        if ($targetDudeId <= 0 || !in_array($targetDudeId, $opposingEligible, true)) {
            throw new UserException(clienttranslate('Choose a Dude in the opposing posse'));
        }

        $ownDude = $game->getCardObjectFromDb($ownDudeId);
        $targetDude = $game->getCardObjectFromDb($targetDudeId);
        if (!$ownDude instanceof Dude || !$targetDude instanceof Dude) {
            throw new UserException(clienttranslate('Invalid Dude selection'));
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

        // Boot your dude in this posse.
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $ownDude->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        // Reload after boot so addShootoutBulletsToDude persists the booted state.
        $freshOwnDude = $game->getCardObjectFromDb($ownDude->Id);
        if ($freshOwnDude instanceof Dude) {
            $game->addShootoutBulletsToDude($freshOwnDude, -1, $owner->Id);
            // WHY message: EventHub already sent dudeBulletsChanged from the refresh.
            $game->notifyAllPlayers(
                'message',
                clienttranslate('${dude_inject_code} gets -1 bullets from ${card_inject_code}'),
                [
                    'player_id' => $playerId,
                    'player_name' => $playerName,
                    'dude_inject_code' => $freshOwnDude->getInjectCode(),
                    'card_inject_code' => $owner->getInjectCode(),
                    'card_id' => $freshOwnDude->Id,
                    'dude' => $freshOwnDude->getPropertyArray($game),
                ]
            );
        }

        // Send a dude in the other posse home booted.
        $freshTarget = $game->getCardObjectFromDb($targetDude->Id);
        $ended = false;
        if ($freshTarget instanceof Dude) {
            $ended = $game->sendOpposingDudeHomeBootedByAbility(
                $freshTarget,
                clienttranslate('is sent home booted by Pistol Whip')
            );
        }

        $game->globals->set(Game::CHOSEN_ACTION, '');
        if ($ended) {
            $game->gamestate->nextState('end');
            return;
        }

        $game->advanceShootoutPlaysAfterPlay();
    }
}
