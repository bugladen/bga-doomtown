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
 * Coachwhip! (_24224) — Cheatin' Resolution: The cheatin' player boots one of
 * their dudes. If this is a shootout, the dude is aced instead. If your hand
 * is legal, you choose the target instead.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\HandAction;
use Bga\Games\doomtown\cards\dt2\_24224;

class Action_24224 extends HandAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Cheatin\' Resolution: boot/ace a cheatin\' player\'s dude');
        $this->RequiresLeaderSelected = false;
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

        $isShootout = $this->isShootoutContext($game);
        $cheatinPlayerId = $this->findEligibleCheatinOpponentId($playerId, $isShootout, $game);
        if ($cheatinPlayerId <= 0) {
            return false;
        }

        return !empty($this->getValidTargetDudeIds($cheatinPlayerId, $isShootout, $game));
    }

    /**
     * Pay cost, discard Coachwhip! on announce, mark Cheatin' Resolution used
     * against the cheatin' opponent, and transition into target selection.
     */
    public function beginResolution(Game $game, string $mode): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24224 || (int) $owner->OwnerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Location !== $game->getPlayerHandName($playerId)) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $cost = $this->getTotalGhostRockCost($game);
        if ($cost > 0 && $game->getPlayerStash($playerId) < $cost) {
            throw new UserException(clienttranslate('You do not have enough Ghost Rock'));
        }

        $isShootout = ($mode === 'shootout');
        $cheatinPlayerId = $this->findEligibleCheatinOpponentId($playerId, $isShootout, $game);
        if ($cheatinPlayerId <= 0) {
            throw new UserException(clienttranslate('No eligible cheatin\' opponent'));
        }

        $targetIds = $this->getValidTargetDudeIds($cheatinPlayerId, $isShootout, $game);
        if (empty($targetIds)) {
            throw new UserException(clienttranslate('No eligible dude to target'));
        }

        if ($cost > 0) {
            $game->adjustPlayerStash($playerId, -$cost);
        }
        $game->discardPlayedHandAction($owner, $playerId);
        $game->markCheatinResolutionUsedAgainst($cheatinPlayerId);

        $isLegal = $this->isPlayerHandLegal($playerId, $isShootout, $game);
        $chooserId = $isLegal ? $playerId : $cheatinPlayerId;

        $game->globals->set(Game::CHEATIN_RESOLUTION_CONTEXT, json_encode([
            'mode' => $mode,
            'casterId' => $playerId,
            'cheatinPlayerId' => $cheatinPlayerId,
            'chooserId' => $chooserId,
            'cardId' => $owner->Id,
            'actionId' => $this->Id,
        ]));

        if ($chooserId !== $playerId) {
            $game->gamestate->changeActivePlayer($chooserId);
        }

        $game->gamestate->nextState('24224');
    }

    /**
     * Resolve the chosen target dude: ace in a shootout, boot in Gamblin'.
     */
    public static function resolveTarget(Game $game, int $dudeId): void
    {
        $ctx = self::readContext($game);
        if ($ctx === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $chooserId = $ctx['chooserId'];
        if ((int) $game->getActivePlayerId() !== $chooserId || (int) $game->getCurrentPlayerId() !== $chooserId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $isShootout = ($ctx['mode'] === 'shootout');
        $validIds = self::validTargetDudeIdsFor($ctx['cheatinPlayerId'], $isShootout, $game);
        if (!in_array($dudeId, $validIds, true)) {
            throw new UserException(clienttranslate('Choose an eligible dude'));
        }

        $dude = $game->getCardObjectFromDb($dudeId);
        if (!$dude instanceof Dude) {
            throw new UserException(clienttranslate('Choose an eligible dude'));
        }

        if ($isShootout) {
            $removedFromPosse = $game->removeDudeFromShootoutPosseIfPresent($dude->Id);
            $game->aceDudeFromPlayByEffect($dude, $ctx['casterId'], $ctx['cardId']);
            if ($removedFromPosse) {
                $game->notifyPosseSync();
            }
        } else {
            $game->world->buildWorld();
            $game->world->queueEvent(EventFactory::createCardBootedEvent($chooserId, $dude->Id));
            $game->world->runEvents(true);
        }

        $game->globals->set(Game::CHEATIN_RESOLUTION_CONTEXT, '');

        // WHY: Restore active player to the Coachwhip! caster so turn order advances
        // from the player who played the Cheatin' Resolution, not the opponent who chose.
        if ($chooserId !== $ctx['casterId']) {
            $game->gamestate->changeActivePlayer($ctx['casterId']);
        }

        if ($isShootout) {
            $game->advanceShootoutResolutionAfterPlay();
        } else {
            $game->advanceGamblinCheatinResolutionAfterPlay();
        }
    }

    /**
     * @return array{mode: string, casterId: int, cheatinPlayerId: int, chooserId: int, cardId: int, actionId: string}|null
     */
    public static function readContext(Game $game): ?array
    {
        $raw = (string) $game->globals->get(Game::CHEATIN_RESOLUTION_CONTEXT, '');
        if ($raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return null;
        }

        return [
            'mode' => (string) ($decoded['mode'] ?? ''),
            'casterId' => (int) ($decoded['casterId'] ?? 0),
            'cheatinPlayerId' => (int) ($decoded['cheatinPlayerId'] ?? 0),
            'chooserId' => (int) ($decoded['chooserId'] ?? 0),
            'cardId' => (int) ($decoded['cardId'] ?? 0),
            'actionId' => (string) ($decoded['actionId'] ?? ''),
        ];
    }

    /**
     * @return list<int>
     */
    public static function validTargetDudeIdsFor(int $cheatinPlayerId, bool $isShootout, Game $game): array
    {
        $ids = [];
        foreach ($game->getInPlayDudesForPlayer($cheatinPlayerId) as $dude) {
            if (!$isShootout && $dude->Booted) {
                continue;
            }
            $ids[] = (int) $dude->Id;
        }

        return $ids;
    }

    private function isShootoutContext(Game $game): bool
    {
        return (string) $game->globals->get(Game::SHOOTOUT_LOCATION, '') !== '';
    }

    private function findEligibleCheatinOpponentId(int $playerId, bool $isShootout, Game $game): int
    {
        if ($isShootout) {
            $opponentId = $game->getShootoutOpponentId($playerId);
            if ($opponentId <= 0 || $game->hasCheatinResolutionBeenUsedAgainst($opponentId)) {
                return 0;
            }
            $oppHand = $game->evaluateGamblingHand($opponentId);
            if ($oppHand === null || !$oppHand->isCheatin()) {
                return 0;
            }

            return $opponentId;
        }

        $cheatinPlayers = $this->getGamblinCheatinPlayers($game);
        foreach ($cheatinPlayers as $cid) {
            if ($cid <= 0 || $cid === $playerId) {
                continue;
            }
            if ($game->hasCheatinResolutionBeenUsedAgainst($cid)) {
                continue;
            }
            if (!empty(self::validTargetDudeIdsFor($cid, false, $game))) {
                return $cid;
            }
        }

        return 0;
    }

    /**
     * @return list<int>
     */
    private function getGamblinCheatinPlayers(Game $game): array
    {
        $raw = (string) $game->globals->get(Game::GAMBLIN_CHEATIN_PLAYERS, '[]');
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_map('intval', $decoded));
    }

    /**
     * @return list<int>
     */
    private function getValidTargetDudeIds(int $cheatinPlayerId, bool $isShootout, Game $game): array
    {
        return self::validTargetDudeIdsFor($cheatinPlayerId, $isShootout, $game);
    }

    private function isPlayerHandLegal(int $playerId, bool $isShootout, Game $game): bool
    {
        if ($isShootout) {
            $myHand = $game->evaluateGamblingHand($playerId);

            return $myHand !== null && !$myHand->isCheatin();
        }

        $cheatinPlayers = $this->getGamblinCheatinPlayers($game);

        return !in_array($playerId, $cheatinPlayers, true);
    }
}
