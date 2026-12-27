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
 * Bowie Knife (_24149) — attach from hand as a Shootout play.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24149;

class Action_24149 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Bowie Knife');
    }

    public function isShootoutAction(): bool
    {
        return true;
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        // WHY: Skip CardAction's in-play gate — this play attaches the Goods from hand.
        if ($this->Used) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24149) {
            return false;
        }
        if ((int) $owner->OwnerId !== $playerId) {
            return false;
        }
        if ($owner->Location !== $game->getPlayerHandName($playerId)) {
            return false;
        }
        if ((int) $game->globals->get(Game::SHOOTOUT_ACTIVE, 0) !== 1) {
            return false;
        }

        $leaderId = (int) $game->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0);
        $markId = (int) $game->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
        if ($playerId !== $leaderId && $playerId !== $markId) {
            return false;
        }

        $cost = $owner->getEffectiveCost($game, $playerId);
        if ($game->getPlayerStash($playerId) < $cost) {
            return false;
        }

        return $this->getEligibleHostDudeIds($game, $playerId) !== [];
    }

    /**
     * Controlled dudes in this player's posse who can still take a Weapon.
     * Booted hosts and uncontrolled locations are legal (printed parenthetical).
     *
     * @return list<int>
     */
    public function getEligibleHostDudeIds(Game $game, int $playerId): array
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
            if ((int) $dude->ControllerId !== $playerId || !$dude->isInPlay()) {
                continue;
            }
            if ($game->dudeHasAttachedKeyword($dude->Id, 'Weapon')) {
                continue;
            }
            $eligible[] = $dude->Id;
        }

        return $eligible;
    }

    public function getPropertyArray(Game $game): array
    {
        $props = parent::getPropertyArray($game);
        $owner = $this->getOwningCard($game);
        $props['fromHand'] = true;
        $props['cost'] = $owner instanceof Goods
            ? $owner->getEffectiveCost($game, (int) $owner->OwnerId)
            : 0;
        $props['available'] = true;

        return $props;
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        unset($stateName);
        $playerId = (int) $game->getActivePlayerId();
        $owner = $this->getOwningCard($game);

        if ($state === States::SHOOTOUT_24149) {
            return [
                'dudeIds' => $this->getEligibleHostDudeIds($game, $playerId),
                'cardId' => $owner?->Id ?? 0,
                'cost' => $owner instanceof Goods ? $owner->getEffectiveCost($game, $playerId) : 0,
                'shootout' => $game->getShootoutClientState(),
            ];
        }

        return [];
    }

    public function resolveAttach(Game $game, int $dudeId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24149 || !$this->isAvailableToPlayer($playerId, $game)) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $eligible = $this->getEligibleHostDudeIds($game, $playerId);
        if ($dudeId <= 0 || !in_array($dudeId, $eligible, true)) {
            throw new UserException(clienttranslate('Choose a Dude in your posse who can attach this Weapon'));
        }

        $dude = $game->getCardObjectFromDb($dudeId);
        if (!$dude instanceof Dude) {
            throw new UserException(clienttranslate('Invalid Dude selection'));
        }

        $cost = $owner->getEffectiveCost($game, $playerId);
        $stash = $game->getPlayerStash($playerId);
        if ($stash < $cost) {
            throw new UserException(clienttranslate('You do not have enough Ghost Rock'));
        }

        $remaining = $stash - $cost;
        $game->DbQuery(
            "UPDATE player SET player_stash = {$remaining} WHERE player_id = {$playerId}"
        );

        $game->attachGoodsToDude($owner, $dude, $playerId, false);

        $freshGoods = $game->getCardObjectFromDb($owner->Id);
        $freshDude = $game->getCardObjectFromDb($dude->Id);
        if (!$freshGoods instanceof Goods || !$freshDude instanceof Dude) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $props = $freshGoods->getPropertyArray($game);
        $props['attachedToDudeId'] = $freshDude->Id;
        $props['ownerId'] = $playerId;
        $props['controllerId'] = $playerId;

        $dudeProps = $freshDude->getPropertyArray($game);
        $dudeProps['ownerId'] = $playerId;
        $dudeProps['controllerId'] = $playerId;

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        $game->notifyAllPlayers(
            'attachGoods',
            clienttranslate('${player_name} attaches ${goods_inject_code} to ${dude_inject_code} as a Shootout play (pays ${cost} Ghost Rock)'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'goods_inject_code' => $freshGoods->getInjectCode(),
                'dude_inject_code' => $freshDude->getInjectCode(),
                'goods' => $props,
                'dude' => $dudeProps,
                'dude_id' => $freshDude->Id,
                'stash' => $remaining,
                'cost' => $cost,
                'influence' => $game->getTotalInfluenceForPlayer($playerId),
                'control' => $game->getTotalControlForPlayer($playerId),
            ]
        );

        $game->raiseCardEnteredPlayEvent($freshGoods, $playerId, $freshGoods->Location, 'attachGoods');
        $game->notifyPosseSync();
        $game->advanceShootoutPlaysAfterPlay(false);
    }
}
