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
 * The Stakes Just Rose (_24220) — Shootout: One of your dudes joins your posse
 * and becomes a stud.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\HandAction;

class Action_24220 extends HandAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('The Stakes Just Rose');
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

        $leaderPlayerId = (int) $game->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0);
        $markPlayerId = (int) $game->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
        if ($playerId !== $leaderPlayerId && $playerId !== $markPlayerId) {
            return false;
        }

        return $this->getJoinableDudeIds($game, $playerId) !== [];
    }

    /**
     * Own in-play dudes who are not already in a posse.
     *
     * WHY not getPosseJoinInfo: this is a card-effect join. Cards Rule All
     * disregards Form Posses nearby / boot. The dude keeps their boot state;
     * joinDudeToPosseByAbility moves them if needed.
     *
     * @return list<int>
     */
    public function getJoinableDudeIds(Game $game, int $playerId): array
    {
        $shootoutLocation = (string) $game->globals->get(Game::SHOOTOUT_LOCATION, '');
        if ($shootoutLocation === '') {
            return [];
        }

        $ids = [];
        foreach ($game->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId !== $playerId || !$dude->isInPlay()) {
                continue;
            }
            if ($game->isDudeInPlayerPosse($dude->Id, $playerId)) {
                continue;
            }
            $leaderPosse = $game->getPosseIds(Game::SHOOTOUT_LEADER_POSSE);
            $markPosse = $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE);
            if (in_array($dude->Id, $leaderPosse, true) || in_array($dude->Id, $markPosse, true)) {
                continue;
            }
            if (!$game->canOpposingShootoutAbilityAffectDude($dude, $playerId)) {
                continue;
            }
            $ids[] = $dude->Id;
        }

        return $ids;
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $playerId = (int) $game->getActivePlayerId();
        $owner = $this->getOwningCard($game);

        return [
            'targetDudeIds' => $this->getJoinableDudeIds($game, $playerId),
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

        $eligible = $this->getJoinableDudeIds($game, $playerId);
        if ($dudeId <= 0 || !in_array($dudeId, $eligible, true)) {
            throw new UserException(clienttranslate('Choose one of your dudes who can join this posse'));
        }

        $target = $game->getCardObjectFromDb($dudeId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('Choose one of your dudes who can join this posse'));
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

        $target = $game->getCardObjectFromDb($dudeId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('Choose one of your dudes who can join this posse'));
        }

        if (!$game->joinDudeToPosseByAbility($target, $playerId)) {
            throw new UserException(clienttranslate('That Dude cannot join this posse'));
        }

        $fresh = $game->getCardObjectFromDb($dudeId);
        if ($fresh instanceof Dude) {
            // WHY Stud-until-end: Shootout "becomes a stud" lasts until the shootout ends.
            $game->markDudeStudUntilShootoutEnd($fresh->Id, $owner->Id);
            $fresh = $game->getCardObjectFromDb($dudeId);
        }

        if ($fresh instanceof Dude) {
            $game->notifyAllPlayers(
                'message',
                clienttranslate('${dude_inject_code} joins the posse and becomes a stud until the end of the shootout from ${card_inject_code}'),
                [
                    'player_id' => $playerId,
                    'player_name' => $playerName,
                    'dude_inject_code' => $fresh->getInjectCode(),
                    'card_inject_code' => $owner->getInjectCode(),
                    'card_id' => $fresh->Id,
                    'dude' => $fresh->getPropertyArray($game),
                ]
            );
        }

        $game->globals->set(Game::CHOSEN_ACTION, '');
        // WHY after Stud: a paid Ramiro (_24093) should already be Stud in the posse.
        if ($game->openPending24093Window(Game::RESUME_24093_SHOOTOUT_PLAYS)) {
            return;
        }
        $game->advanceShootoutPlaysAfterPlay();
    }
}
