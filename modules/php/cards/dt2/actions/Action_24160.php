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
 * Winchester Model 1873 (_24160) — Shootout, Boot:
 * Boot this dude to give them +1 bullets and make them a stud.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24160;

class Action_24160 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Boot this dude for +1 bullets and Stud');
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
        if (!$owner instanceof _24160 || $owner->Booted) {
            return false;
        }

        $host = $this->getHostDude($game);
        if ($host === null || (int) $host->ControllerId !== $playerId) {
            return false;
        }
        // WHY: "Boot this dude" is a second printed boot cost. An already-booted
        // host cannot pay it (rulebook: if you cannot boot a card, you cannot
        // use that boot ability). The Shootout, Boot on the Winchester is separate.
        if ($host->Booted) {
            return false;
        }
        if (!$game->isDudeInPlayerPosse($host->Id, $playerId)) {
            return false;
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);
        $host = $this->getHostDude($game);

        $args['goodsId'] = $this->OwnerId;
        $args['hostDudeId'] = $host?->Id ?? 0;
        $args['shootout'] = $game->getShootoutClientState();

        return $args;
    }

    /**
     * Confirm: boot Winchester and host, then +1 bullets and Stud until shootout end.
     */
    public function resolveConfirm(Game $game): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24160 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $host = $this->getHostDude($game);
        if ($host === null || (int) $host->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if (!$game->isDudeInPlayerPosse($host->Id, $playerId)) {
            throw new UserException(clienttranslate('This dude must be in your posse'));
        }
        if ($host->Booted) {
            throw new UserException(clienttranslate('This dude is already booted'));
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} boots ${card_inject_code} and ${dude_inject_code} to give them +1 bullets and make them a stud until the end of the shootout'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_inject_code' => $owner->getInjectCode(),
                'dude_inject_code' => $host->getInjectCode(),
            ]
        );

        // WHY: Boot is a printed cost on the Winchester, and "Boot this dude"
        // is a second printed cost. Pay both before the +1 / Stud effect.
        $game->world->buildWorld();
        $game->world->addCardToWorld($owner);
        $game->world->addCardToWorld($host);
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $host->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        // WHY reload: persistDudeBooted writes Booted on the host. A stale
        // object would write Booted false back when ShootoutBullets persist.
        $freshHost = $game->getCardObjectFromDb($host->Id);
        if (!$freshHost instanceof Dude) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $game->addShootoutBulletsToDude($freshHost, 1, $owner->Id);
        // WHY Jacqueline helper: Shootout ability duration = end of shootout.
        // Panel badges only — board seats keep printed Stud/Draw.
        $game->markDudeStudUntilShootoutEnd($freshHost->Id, $owner->Id);

        $this->markActionUsed($game, $owner->Id);
        $game->advanceShootoutPlaysAfterPlay();
    }

    public function getHostDude(Game $game): ?Dude
    {
        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24160) {
            return null;
        }
        if (preg_match('/^Dude-(\d+)$/', $owner->Location, $m) !== 1) {
            return null;
        }
        $host = $game->getCardObjectFromDb((int) $m[1]);

        return $host instanceof Dude ? $host : null;
    }

    private function markActionUsed(Game $game, int $ownerCardId): void
    {
        $game->world->buildWorld();
        $owner = $game->getCardObjectFromDb($ownerCardId);
        if (!$owner instanceof _24160) {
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
