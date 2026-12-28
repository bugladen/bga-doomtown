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
 * Quickdraw Handgun (_24165) — Cheatin' Resolution, Boot: If you have a legal draw
 * hand, exchange draw hands with the cheatin' player. Your new hand is considered legal.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24165;

class Action_24165 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Cheatin\' Resolution: exchange draw hands');
    }

    public function isResolutionAction(): bool
    {
        return true;
    }

    public function isCheatinResolutionAction(): bool
    {
        return true;
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24165 || $owner->Booted) {
            return false;
        }

        $mode = self::getMode($game);
        if ($mode === '') {
            return false;
        }

        $host = $this->getHostDude($game, $owner);
        if ($host === null || (int) $host->ControllerId !== $playerId) {
            return false;
        }
        if ($mode === 'shootout' && !$game->isDudeInPlayerPosse($host->Id, $playerId)) {
            return false;
        }

        // WHY gate: DT2e — an ability that would change nothing cannot be used.
        $myHand = $game->evaluateGamblingHand($playerId, $mode === 'gamblin');
        if ($myHand === null || $myHand->isCheatin()) {
            return false;
        }

        return $this->findCheatinOpponentId($game, $playerId, $mode) > 0;
    }

    /**
     * @return 'shootout'|'gamblin'|''
     */
    public static function getMode(Game $game): string
    {
        if ((int) $game->globals->get(Game::SHOOTOUT_ACTIVE, 0) === 1
            || (string) $game->globals->get(Game::SHOOTOUT_LOCATION, '') !== ''
        ) {
            return 'shootout';
        }
        if ((int) $game->globals->get(Game::GAMBLIN_LOWBALL_PENDING, 0) === 1) {
            return 'gamblin';
        }

        return '';
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state === States::CHEATIN_RESOLUTION_24165) {
            $owner = $this->getOwningCard($game);
            $host = $owner instanceof _24165 ? $this->getHostDude($game, $owner) : null;
            $mode = self::getMode($game);
            $args['cardId'] = $owner instanceof _24165 ? $owner->Id : 0;
            $args['dudeId'] = $host !== null ? $host->Id : 0;
            $args['mode'] = $mode;
            $args['shootout'] = $mode === 'shootout' ? $game->getShootoutClientState() : null;
        }

        return $args;
    }

    public function resolveResolution(Game $game): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24165 || !$this->isAvailableToPlayer($playerId, $game)) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $mode = self::getMode($game);
        $opponentId = $this->findCheatinOpponentId($game, $playerId, $mode);

        $game->world->buildWorld();
        $game->world->addCardToWorld($owner);
        $game->world->queueEvent(EventFactory::createCardBootedEvent($playerId, $owner->Id));
        $game->world->runEvents(true);

        // WHY: Reload after boot runEvents so setUsed writes against fresh Booted state.
        $freshOwner = $game->getCardObjectFromDb($owner->Id);
        if ($freshOwner instanceof _24165) {
            $game->world->addCardToWorld($freshOwner);
            $action = $freshOwner->getActionById($this->Id);
            if ($action instanceof self) {
                $action->setUsed($game, true);
                $game->world->runEvents(true);
            }
            $owner = $freshOwner;
        }

        $game->markCheatinResolutionUsedAgainst($opponentId);
        $game->globals->set(Game::CHOSEN_ACTION, '');
        $game->exchangeDrawHands($playerId, $opponentId, $owner->Id, $mode === 'gamblin', true);

        if ($mode === 'shootout') {
            $game->advanceShootoutResolutionAfterPlay();
        } else {
            $game->advanceGamblinCheatinResolutionAfterPlay();
        }
    }

    private function findCheatinOpponentId(Game $game, int $playerId, string $mode): int
    {
        $candidates = $mode === 'shootout'
            ? [$game->getShootoutOpponentId($playerId)]
            : array_map('intval', array_keys($game->loadPlayersBasicInfos()));

        foreach ($candidates as $opponentId) {
            if ($opponentId <= 0 || $opponentId === $playerId) {
                continue;
            }
            if ($game->hasCheatinResolutionBeenUsedAgainst($opponentId)) {
                continue;
            }
            $hand = $game->evaluateGamblingHand($opponentId, $mode === 'gamblin');
            if ($hand !== null && $hand->isCheatin()) {
                return $opponentId;
            }
        }

        return 0;
    }

    private function getHostDude(Game $game, _24165 $owner): ?Dude
    {
        if (preg_match('/^Dude-(\d+)$/', $owner->Location, $m) !== 1) {
            return null;
        }
        $card = $game->getCardObjectFromDb((int) $m[1]);

        return $card instanceof Dude ? $card : null;
    }
}
