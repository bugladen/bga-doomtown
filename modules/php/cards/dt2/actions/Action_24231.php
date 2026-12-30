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
 * Faster on the Draw (_24231) — Shootout: Give your dude +1 bullets. If they
 * are a Deputy, they become a stud. Give one opposing dude -2 bullets.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\HandAction;

class Action_24231 extends HandAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Faster on the Draw');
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
     * Dudes controlled by $playerId in $playerId's posse.
     *
     * WHY include booted: the printed text does not boot "your dude". Rulebook
     * presence still requires the dude to be in the shootout.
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
            // WHY own-controller still goes through the helper: it returns true
            // for the dude's own controller, so the same gate works for both lists.
            if (!$game->canOpposingShootoutAbilityAffectDude($dude, $playerId)) {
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
            throw new UserException(clienttranslate('Choose a Dude in your posse'));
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

        $freshOwn = $game->getCardObjectFromDb($ownDude->Id);
        if ($freshOwn instanceof Dude) {
            // WHY ShootoutBullets: Shootout abilities last until the end of the shootout.
            $game->addShootoutBulletsToDude($freshOwn, 1, $owner->Id);
            $freshOwn = $game->getCardObjectFromDb($freshOwn->Id);
            $becameStud = false;
            if ($freshOwn instanceof Dude && $freshOwn->hasKeyword('Deputy')) {
                // WHY Jacqueline helper: duration = end of shootout. hasKeyword
                // includes GrantedKeywords (Tin Star / Bobo).
                $game->markDudeStudUntilShootoutEnd($freshOwn->Id, $owner->Id);
                $becameStud = $game->isDudeStudUntilShootoutEnd($freshOwn->Id);
            }

            if ($freshOwn instanceof Dude) {
                if ($becameStud) {
                    $game->notifyAllPlayers(
                        'message',
                        clienttranslate('${dude_inject_code} gets +1 bullets and becomes a stud until the end of the shootout from ${card_inject_code}'),
                        [
                            'player_id' => $playerId,
                            'player_name' => $playerName,
                            'dude_inject_code' => $freshOwn->getInjectCode(),
                            'card_inject_code' => $owner->getInjectCode(),
                            'card_id' => $freshOwn->Id,
                            'dude' => $freshOwn->getPropertyArray($game),
                        ]
                    );
                } else {
                    $game->notifyAllPlayers(
                        'message',
                        clienttranslate('${dude_inject_code} gets +1 bullets from ${card_inject_code}'),
                        [
                            'player_id' => $playerId,
                            'player_name' => $playerName,
                            'dude_inject_code' => $freshOwn->getInjectCode(),
                            'card_inject_code' => $owner->getInjectCode(),
                            'card_id' => $freshOwn->Id,
                            'dude' => $freshOwn->getPropertyArray($game),
                        ]
                    );
                }
            }
        }

        $freshTarget = $game->getCardObjectFromDb($targetDude->Id);
        if ($freshTarget instanceof Dude) {
            $game->addShootoutBulletsToDude($freshTarget, -2, $owner->Id);
            $freshTarget = $game->getCardObjectFromDb($freshTarget->Id);
            if ($freshTarget instanceof Dude) {
                $game->notifyAllPlayers(
                    'message',
                    clienttranslate('${dude_inject_code} gets -2 bullets from ${card_inject_code}'),
                    [
                        'player_id' => $playerId,
                        'player_name' => $playerName,
                        'dude_inject_code' => $freshTarget->getInjectCode(),
                        'card_inject_code' => $owner->getInjectCode(),
                        'card_id' => $freshTarget->Id,
                        'dude' => $freshTarget->getPropertyArray($game),
                    ]
                );
            }
        }

        $game->globals->set(Game::CHOSEN_ACTION, '');
        $game->advanceShootoutPlaysAfterPlay();
    }
}
