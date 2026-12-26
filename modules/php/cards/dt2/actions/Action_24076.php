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
 * Hattie DeLorre (_24076) — Shootout: give one opposing wanted dude -3 bullets
 * until the end of the shootout.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24076;

class Action_24076 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Give -3 bullets');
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
        if (!$owner instanceof _24076) {
            return false;
        }
        // WHY: rulebook § Shootout Plays — a dude must be present in the shootout
        // to use its Shootout ability. Printed text has no Boot, so a booted Hattie
        // may still use it.
        if (!$game->isDudeInPlayerPosse($owner->Id, $playerId)) {
            return false;
        }

        return $this->getOpposingTargetIds($game, $playerId) !== [];
    }

    /**
     * Opposing posse dudes that are wanted and can be affected by this Shootout ability.
     *
     * @return list<int>
     */
    public function getOpposingTargetIds(Game $game, int $playerId): array
    {
        $ids = [];
        foreach ($game->getOpposingPosseDudeIds($playerId) as $dudeId) {
            $dude = $game->getCardObjectFromDb((int) $dudeId);
            if (!$dude instanceof Dude) {
                continue;
            }
            if ((int) $dude->Bounty <= 0) {
                continue;
            }
            if (!$game->canOpposingShootoutAbilityAffectDude($dude, $playerId)) {
                continue;
            }
            $ids[] = $dude->Id;
        }

        return $ids;
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);
        $playerId = (int) $game->getActivePlayerId();

        if ($state === States::SHOOTOUT_24076) {
            $owner = $this->getOwningCard($game);
            $args['dudeId'] = $owner instanceof _24076 ? $owner->Id : 0;
            $args['opposingDudeIds'] = $this->getOpposingTargetIds($game, $playerId);
            $args['shootout'] = $game->getShootoutClientState();
        }

        return $args;
    }

    /**
     * Confirm: chosen opposing wanted dude gets -3 bullets until the end of the shootout.
     */
    public function resolveConfirm(Game $game, int $targetDudeId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24076 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $action = $owner->getActionById($this->Id) ?? $this;
        if (!$action->isAvailableToPlayer($playerId, $game)) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if (!$game->isDudeInPlayerPosse($owner->Id, $playerId)) {
            throw new UserException(clienttranslate('Hattie DeLorre must be in your posse'));
        }

        // WHY: reject against the eligible set before getCardObjectFromDb so a bogus
        // id cannot unserialize null.
        $eligible = $this->getOpposingTargetIds($game, $playerId);
        if ($targetDudeId <= 0 || !in_array($targetDudeId, $eligible, true)) {
            throw new UserException(clienttranslate('Choose an opposing wanted dude'));
        }

        $target = $game->getCardObjectFromDb($targetDudeId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('Choose an opposing wanted dude'));
        }
        if (!$game->canOpposingShootoutAbilityAffectDude($target, $playerId)) {
            throw new UserException(clienttranslate('That dude cannot be affected by this Shootout ability'));
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        // WHY: setUsed writes the World card to DB. getOwningCard is a fresh DB instance —
        // without addCardToWorld($owner), World still holds a stale copy and Used is wiped
        // (same trap as Rattler _24094 / Allie _24078).
        $game->world->buildWorld();
        $game->world->addCardToWorld($owner);

        // WHY: Shootout ability duration = end of shootout. ShootoutBullets folds into
        // ModifiedBullets; refresh clamps the total at 0.
        $game->addShootoutBulletsToDude($target, -3, $owner->Id);

        // WHY message: addShootoutBulletsToDude drains EventCardBulletsChanged and EventHub
        // sends dudeBulletsChanged for the badge. This line is the play log.
        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} uses ${card_inject_code}: ${target_inject_code} gets -3 bullets until the end of the shootout'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_id' => $owner->Id,
                'card_inject_code' => $owner->getInjectCode(),
                'target_id' => $target->Id,
                'target_inject_code' => $target->getInjectCode(),
            ]
        );

        $action->setUsed($game, true);
        $game->world->runEvents(true);

        $game->advanceShootoutPlaysAfterPlay();
    }
}
