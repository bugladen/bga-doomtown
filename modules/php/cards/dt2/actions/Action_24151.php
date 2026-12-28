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
 * Shotgun (_24151) — Shootout, Boot:
 * Ace an opposing dude with value lower than this dude's bullet rating.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24151;

class Action_24151 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Ace a lower-value opposing dude');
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
        if (!$owner instanceof _24151 || $owner->Booted) {
            return false;
        }

        $host = $this->getHostDude($game);
        if ($host === null || (int) $host->ControllerId !== $playerId) {
            return false;
        }
        // WHY: printed Boot is on the Shotgun. A booted host may still use it.
        if (!$game->isDudeInPlayerPosse($host->Id, $playerId)) {
            return false;
        }

        return $this->getOpposingTargetIds($game, $playerId) !== [];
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

        if ($state === States::SHOOTOUT_24151) {
            $args['opposingDudeIds'] = $this->getOpposingTargetIds($game, $playerId);
            $args['bulletRating'] = $host !== null ? (int) $host->ModifiedBullets : 0;
        }

        return $args;
    }

    /**
     * Confirm opposing dude: boot Shotgun (cost), ace the target, mark Used.
     */
    public function resolveConfirmTarget(Game $game, int $targetDudeId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24151 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $host = $this->getHostDude($game);
        if ($host === null || !$game->isDudeInPlayerPosse($host->Id, $playerId)) {
            throw new UserException(clienttranslate('This dude must be in your posse'));
        }

        if (!in_array($targetDudeId, $this->getOpposingTargetIds($game, $playerId), true)) {
            throw new UserException(clienttranslate('Choose an opposing dude with lower value than this dude\'s bullet rating'));
        }

        $target = $game->getCardObjectFromDb($targetDudeId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('Choose an opposing dude with lower value than this dude\'s bullet rating'));
        }
        if (!$game->canOpposingShootoutAbilityAffectDude($target, $playerId)) {
            throw new UserException(clienttranslate('That dude cannot be affected by this Shootout ability'));
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();
        $targetValue = $target->getValueForCardEffect($game, $playerId);
        $bulletRating = (int) $host->ModifiedBullets;

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} uses ${card_inject_code} to ace ${dude_inject_code} (value ${value} — needs lower than bullet rating ${bullet_rating})'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_inject_code' => $owner->getInjectCode(),
                'dude_inject_code' => $target->getInjectCode(),
                'value' => $targetValue,
                'bullet_rating' => $bulletRating,
            ]
        );

        // WHY: Boot is a printed cost — pay via EventCardBooted before the ace.
        $game->world->buildWorld();
        $game->world->addCardToWorld($owner);
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        $ended = $game->aceOpposingDudeByAbility($target);

        $this->markActionUsed($game, $owner->Id);
        $game->advanceShootoutPlaysAfterPlay($ended);
    }

    public function getHostDude(Game $game): ?Dude
    {
        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24151) {
            return null;
        }
        if (preg_match('/^Dude-(\d+)$/', $owner->Location, $m) !== 1) {
            return null;
        }
        $host = $game->getCardObjectFromDb((int) $m[1]);

        return $host instanceof Dude ? $host : null;
    }

    /**
     * Opposing posse dudes whose card-effect value is strictly lower than the
     * host's current bullet rating.
     *
     * WHY getValueForCardEffect: Shotgun is an opposing card effect, so Tusk
     * (_24154) +5 must count. WHY ModifiedBullets: rulebook "current bullet
     * rating (i.e. number of bullets)".
     *
     * @return list<int>
     */
    public function getOpposingTargetIds(Game $game, int $playerId): array
    {
        $host = $this->getHostDude($game);
        if ($host === null) {
            return [];
        }
        $bulletRating = (int) $host->ModifiedBullets;

        $ids = [];
        foreach ($game->getOpposingPosseDudeIds($playerId) as $dudeId) {
            $dude = $game->getCardObjectFromDb((int) $dudeId);
            if (!$dude instanceof Dude) {
                continue;
            }
            if (!$game->canOpposingShootoutAbilityAffectDude($dude, $playerId)) {
                continue;
            }
            if ($dude->getValueForCardEffect($game, $playerId) < $bulletRating) {
                $ids[] = $dude->Id;
            }
        }

        return $ids;
    }

    private function markActionUsed(Game $game, int $ownerCardId): void
    {
        $game->world->buildWorld();
        $owner = $game->getCardObjectFromDb($ownerCardId);
        if (!$owner instanceof _24151) {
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
}
