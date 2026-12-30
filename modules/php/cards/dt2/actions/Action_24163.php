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
 * Pinto (_24163) — Shootout, Boot:
 * "This dude joins your posse (without booting, and even if booted)."
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24163;

class Action_24163 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Join posse');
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
        if (!$owner instanceof _24163 || $owner->Booted) {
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

        // WHY: Pinto has no secondary effect, so it is only legal when the host
        // is not yet in the player's posse (works whether host is booted or unbooted).
        return !$game->isDudeInPlayerPosse($host->Id, $playerId);
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $owner = $this->getOwningCard($game);
        $host = $owner instanceof _24163 ? $this->getHostDude($game, $owner) : null;

        if ($state === States::SHOOTOUT_24163) {
            return [
                'goodsId' => $owner?->Id ?? 0,
                'hostDudeId' => $host?->Id ?? 0,
                'shootout' => $game->getShootoutClientState(),
            ];
        }

        return [];
    }

    /**
     * Boot Pinto and join its host dude to the active player's posse
     * (without booting, and even if booted).
     */
    public function resolveConfirm(Game $game): void
    {
        $playerId = (int) $game->getActivePlayerId();
        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24163 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted) {
            throw new UserException(clienttranslate('That card is already booted'));
        }

        $host = $this->getHostDude($game, $owner);
        if ($host === null || (int) $host->ControllerId !== $playerId || !$host->isInPlay()) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        if ($game->isDudeInPlayerPosse($host->Id, $playerId)) {
            throw new UserException(clienttranslate('That Dude is already in your posse'));
        }

        // 1. Pay Boot cost on Pinto
        $game->world->buildWorld();
        $game->world->addCardToWorld($owner);
        $game->world->queueEvent(EventFactory::createCardBootedEvent($playerId, $owner->Id));
        $game->world->runEvents(true);

        // 2. Host dude joins your posse (moving if necessary, without booting, even if booted)
        $game->joinDudeToPosseByAbility($host, $playerId);

        // 3. Reload owner from DB, mark ability Used, and advance shootout plays
        $game->world->buildWorld();
        $freshOwner = $game->getCardObjectFromDb($owner->Id);
        if ($freshOwner instanceof _24163) {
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

    private function getHostDude(Game $game, _24163 $owner): ?Dude
    {
        if (!preg_match('/^Dude-(\d+)$/', $owner->Location, $m)) {
            return null;
        }
        $host = $game->getCardObjectFromDb((int) $m[1]);

        return $host instanceof Dude ? $host : null;
    }
}
