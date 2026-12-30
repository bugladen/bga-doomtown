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
 * La Quema (_24145) — Shootout, Boot:
 * "This dude joins your posse (moving if necessary). You may boot an opposing dude."
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24145;

class Action_24145 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Join posse & optionally boot opposing dude');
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
        if (!$owner instanceof _24145 || $owner->Booted) {
            return false;
        }

        $host = $this->getHostDude($game, $owner);
        if ($host === null || (int) $host->ControllerId !== $playerId || !$host->isInPlay()) {
            return false;
        }

        $leaderPlayerId = (int) $game->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0);
        $markPlayerId = (int) $game->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
        if ($playerId !== $leaderPlayerId && $playerId !== $markPlayerId) {
            return false;
        }

        // WHY: DT2e rulebook p. 24 — a goods ability outside the shootout may be used
        // if it moves a dude into the shootout. If the host is NOT in the posse, joining
        // alone changes game state; if already in the posse, require an unbooted opposing dude.
        if (!$game->isDudeInPlayerPosse($host->Id, $playerId)) {
            return true;
        }

        return $this->getOpposingTargetDudeIds($game, $playerId) !== [];
    }

    /**
     * Unbooted dudes in the opposing posse.
     *
     * @return list<int>
     */
    public function getOpposingTargetDudeIds(Game $game, int $playerId): array
    {
        $ids = [];
        foreach ($game->getOpposingPosseDudeIds($playerId) as $dudeId) {
            $card = $game->getCardObjectFromDb((int) $dudeId);
            if ($card instanceof Dude && !$card->Booted && $game->canOpposingShootoutAbilityAffectDude($card, $playerId)) {
                $ids[] = $card->Id;
            }
        }

        return $ids;
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $playerId = (int) $game->getActivePlayerId();
        $owner = $this->getOwningCard($game);
        $host = $owner instanceof _24145 ? $this->getHostDude($game, $owner) : null;
        $hostAlreadyInPosse = $host !== null && $game->isDudeInPlayerPosse($host->Id, $playerId);

        if ($state === States::SHOOTOUT_24145) {
            return [
                'opposingDudeIds' => $this->getOpposingTargetDudeIds($game, $playerId),
                'goodsId' => $owner?->Id ?? 0,
                'hostDudeId' => $host?->Id ?? 0,
                'hostAlreadyInPosse' => $hostAlreadyInPosse,
                'canSkipBoot' => !$hostAlreadyInPosse,
                'shootout' => $game->getShootoutClientState(),
            ];
        }

        return [];
    }

    /**
     * Boot La Quema, join host dude to posse (moving if necessary), and optionally
     * boot an unbooted opposing posse dude ($targetDudeId = 0 skips booting).
     */
    public function resolveConfirm(Game $game, int $targetDudeId = 0): void
    {
        $playerId = (int) $game->getActivePlayerId();
        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24145 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted) {
            throw new UserException(clienttranslate('That card is already booted'));
        }

        $host = $this->getHostDude($game, $owner);
        if ($host === null || (int) $host->ControllerId !== $playerId || !$host->isInPlay()) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $hostAlreadyInPosse = $game->isDudeInPlayerPosse($host->Id, $playerId);
        $target = null;
        if ($targetDudeId > 0) {
            $legalIds = $this->getOpposingTargetDudeIds($game, $playerId);
            if (!in_array($targetDudeId, $legalIds, true)) {
                throw new UserException(clienttranslate('That Dude is not a valid target'));
            }
            $targetCard = $game->getCardObjectFromDb($targetDudeId);
            if (!$targetCard instanceof Dude) {
                throw new UserException(clienttranslate('That Dude is not a valid target'));
            }
            $target = $targetCard;
        } elseif ($hostAlreadyInPosse) {
            throw new UserException(clienttranslate('You must choose an opposing Dude to boot'));
        }

        // 1. Pay Boot cost on La Quema
        $game->world->buildWorld();
        $game->world->addCardToWorld($owner);
        $game->world->queueEvent(EventFactory::createCardBootedEvent($playerId, $owner->Id));
        $game->world->runEvents(true);

        // 2. Host dude joins your posse (moving if necessary)
        if (!$hostAlreadyInPosse) {
            $game->joinDudeToPosseByAbility($host, $playerId);
        }

        // 3. Optionally boot an opposing dude
        if ($target !== null) {
            $game->world->buildWorld();
            $game->world->addCardToWorld($target);
            $game->world->queueEvent(EventFactory::createCardBootedEvent($playerId, $target->Id));
            $game->world->runEvents(true);
        }

        // 4. Reload owner from DB, mark ability Used, and advance shootout plays
        $game->world->buildWorld();
        $freshOwner = $game->getCardObjectFromDb($owner->Id);
        if ($freshOwner instanceof _24145) {
            $game->world->addCardToWorld($freshOwner);
            $action = $freshOwner->getActionById($this->Id);
            if ($action instanceof self) {
                $action->setUsed($game, true);
            }
            $game->world->runEvents(true);
        }
        if ($game->openPending24093Window(Game::RESUME_24093_SHOOTOUT_PLAYS)) {
            return;
        }
        $game->advanceShootoutPlaysAfterPlay(false);
    }

    private function getHostDude(Game $game, _24145 $owner): ?Dude
    {
        if (!preg_match('/^Dude-(\d+)$/', $owner->Location, $m)) {
            return null;
        }
        $host = $game->getCardObjectFromDb((int) $m[1]);

        return $host instanceof Dude ? $host : null;
    }
}
