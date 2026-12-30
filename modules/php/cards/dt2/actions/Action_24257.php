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
 * Point Blank (_24257) — Resolution: Boot your non-token stud dude in this
 * posse. Your opponent must ace a dude in their posse with lower bullets
 * than your dude's bullets.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\HandAction;
use Bga\Games\doomtown\cards\dt2\_24257;

class Action_24257 extends HandAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Point Blank');
        $this->RequiresLeaderSelected = false;
    }

    public function isResolutionAction(): bool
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

        return $this->getEligibleStudDudeIds($game, $playerId) !== [];
    }

    /**
     * Unbooted non-token studs the player controls in this posse that have at
     * least one opposing posse dude with strictly lower bullets.
     *
     * @return list<int>
     */
    public function getEligibleStudDudeIds(Game $game, int $playerId): array
    {
        $ids = [];
        foreach ($this->getPlayerPosseDudeIds($game, $playerId) as $dudeId) {
            $dude = $game->getCardObjectFromDb($dudeId);
            if (!$dude instanceof Dude) {
                continue;
            }
            if ((int) $dude->ControllerId !== $playerId) {
                continue;
            }
            // WHY: Boot is a cost — a booted stud cannot pay it.
            if ($dude->Booted) {
                continue;
            }
            // WHY: Printed "non-token". Gunslinger _24261 is a Stud token in posse.
            if ($dude->hasKeyword('Token')) {
                continue;
            }
            if ($game->getEffectiveBulletType($dude) !== 'Stud') {
                continue;
            }
            if ($this->getAceTargetDudeIds($game, $playerId, $dude->Id) === []) {
                continue;
            }
            $ids[] = $dude->Id;
        }

        return $ids;
    }

    /**
     * Opposing posse dudes with strictly lower bullets than the chosen stud.
     *
     * WHY no Hiding in the Shadows filter: Point Blank is a Resolution ability.
     * That Condition blocks Shootout abilities only (ruling 2026-12-23).
     *
     * @return list<int>
     */
    public function getAceTargetDudeIds(Game $game, int $casterId, int $studDudeId): array
    {
        $stud = $game->getCardObjectFromDb($studDudeId);
        if (!$stud instanceof Dude) {
            return [];
        }

        $studBullets = max(0, (int) $stud->ModifiedBullets);
        $opponentId = $game->getShootoutOpponentId($casterId);
        if ($opponentId <= 0) {
            return [];
        }

        $ids = [];
        foreach ($this->getPlayerPosseDudeIds($game, $opponentId) as $dudeId) {
            $dude = $game->getCardObjectFromDb($dudeId);
            if (!$dude instanceof Dude) {
                continue;
            }
            if ((int) $dude->ControllerId !== $opponentId) {
                continue;
            }
            if (max(0, (int) $dude->ModifiedBullets) >= $studBullets) {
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
        $playerId = (int) $game->getActivePlayerId();
        $owner = $this->getOwningCard($game);

        return [
            'dudeIds' => $this->getEligibleStudDudeIds($game, $playerId),
            'cardId' => $owner?->Id ?? 0,
            'shootout' => $game->getShootoutClientState(),
        ];
    }

    /**
     * Pay / discard on confirm, boot the chosen stud, then hand the ace to the opponent.
     */
    public function resolveConfirm(Game $game, int $studDudeId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24257 || !$this->isAvailableToPlayer($playerId, $game)) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $eligible = $this->getEligibleStudDudeIds($game, $playerId);
        if ($studDudeId <= 0 || !in_array($studDudeId, $eligible, true)) {
            throw new UserException(clienttranslate('Choose a non-token stud dude in this posse'));
        }

        $stud = $game->getCardObjectFromDb($studDudeId);
        if (!$stud instanceof Dude) {
            throw new UserException(clienttranslate('Choose a non-token stud dude in this posse'));
        }

        $opponentId = $game->getShootoutOpponentId($playerId);
        if ($opponentId <= 0) {
            throw new UserException(clienttranslate('That Action is not available'));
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

        $game->world->buildWorld();
        $game->world->addCardToWorld($stud);
        $game->world->queueEvent(EventFactory::createCardBootedEvent($playerId, $stud->Id));
        $game->world->runEvents(true);

        $stud = $game->getCardObjectFromDb($stud->Id);
        if (!$stud instanceof Dude) {
            throw new UserException(clienttranslate('Choose a non-token stud dude in this posse'));
        }

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${card_inject_code}: ${player_name} boots ${dude_inject_code}'),
            [
                'card_id' => $owner->Id,
                'card_inject_code' => $owner->getInjectCode(),
                'player_id' => $playerId,
                'player_name' => $playerName,
                'dude_id' => $stud->Id,
                'dude_inject_code' => $stud->getInjectCode(),
            ]
        );

        $game->globals->set(Game::POINT_BLANK_CONTEXT, json_encode([
            'casterId' => $playerId,
            'opponentId' => $opponentId,
            'cardId' => $owner->Id,
            'actionId' => $this->Id,
            'studDudeId' => $stud->Id,
            'studBullets' => max(0, (int) $stud->ModifiedBullets),
        ]));
        $game->globals->set(Game::CHOSEN_ACTION, '');

        $game->gamestate->changeActivePlayer($opponentId);
        $game->giveExtraTime($opponentId);
        $game->gamestate->nextState('ace');
    }

    /**
     * Opponent aces one of their posse dudes with lower bullets than the booted stud.
     */
    public static function resolveAce(Game $game, int $dudeId): void
    {
        $ctx = self::readContext($game);
        if ($ctx === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $opponentId = $ctx['opponentId'];
        if ((int) $game->getActivePlayerId() !== $opponentId || (int) $game->getCurrentPlayerId() !== $opponentId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $validIds = self::aceTargetDudeIdsFor($game, $ctx);
        if (!in_array($dudeId, $validIds, true)) {
            throw new UserException(clienttranslate('Choose a dude in your posse with lower bullets'));
        }

        $dude = $game->getCardObjectFromDb($dudeId);
        if (!$dude instanceof Dude) {
            throw new UserException(clienttranslate('Choose a dude in your posse with lower bullets'));
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$opponentId]['player_name'] ?? $game->getActivePlayerName();
        $source = $game->getCardObjectFromDb($ctx['cardId']);

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} aces ${dude_inject_code} for ${card_inject_code}'),
            [
                'player_id' => $opponentId,
                'player_name' => $playerName,
                'dude_id' => $dude->Id,
                'dude_inject_code' => $dude->getInjectCode(),
                'card_id' => $ctx['cardId'],
                'card_inject_code' => $source !== null ? $source->getInjectCode() : '',
            ]
        );

        $removedFromPosse = $game->removeDudeFromShootoutPosseIfPresent($dude->Id);
        // WHY caster, not the chooser: rulebook — if you ace an opposing wanted
        // dude with a card ability, you gain that bounty. The opponent only picks
        // which of their dudes to ace; passing $opponentId would skip bounty
        // because awardBountyToPlayer ignores the aced dude's own controller.
        $game->aceDudeFromPlayByEffect($dude, $ctx['casterId'], $ctx['cardId']);
        if ($removedFromPosse) {
            $game->notifyPosseSync();
        }

        $game->globals->set(Game::POINT_BLANK_CONTEXT, '');

        // WHY: Restore the caster so Resolution turn order advances from the player
        // who played Point Blank, not the opponent who chose the ace.
        $game->gamestate->changeActivePlayer($ctx['casterId']);
        $game->advanceShootoutResolutionAfterPlay();
    }

    /**
     * @return array{casterId: int, opponentId: int, cardId: int, actionId: string, studDudeId: int, studBullets: int}|null
     */
    public static function readContext(Game $game): ?array
    {
        $raw = (string) $game->globals->get(Game::POINT_BLANK_CONTEXT, '');
        if ($raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return null;
        }

        return [
            'casterId' => (int) ($decoded['casterId'] ?? 0),
            'opponentId' => (int) ($decoded['opponentId'] ?? 0),
            'cardId' => (int) ($decoded['cardId'] ?? 0),
            'actionId' => (string) ($decoded['actionId'] ?? ''),
            'studDudeId' => (int) ($decoded['studDudeId'] ?? 0),
            'studBullets' => (int) ($decoded['studBullets'] ?? 0),
        ];
    }

    /**
     * @param array{casterId: int, opponentId: int, cardId: int, actionId: string, studDudeId: int, studBullets: int} $ctx
     * @return list<int>
     */
    public static function aceTargetDudeIdsFor(Game $game, array $ctx): array
    {
        $action = new self();
        $ids = $action->getAceTargetDudeIds($game, $ctx['casterId'], $ctx['studDudeId']);
        if ($ids !== []) {
            return $ids;
        }

        // WHY fallback: if the stud left play after boot, still compare against the
        // bullets stored when Point Blank resolved.
        $studBullets = $ctx['studBullets'];
        $opponentId = $ctx['opponentId'];
        $fallback = [];
        foreach ($action->getPlayerPosseDudeIds($game, $opponentId) as $id) {
            $dude = $game->getCardObjectFromDb($id);
            if (!$dude instanceof Dude) {
                continue;
            }
            if (max(0, (int) $dude->ModifiedBullets) >= $studBullets) {
                continue;
            }
            $fallback[] = $dude->Id;
        }

        return $fallback;
    }

    /**
     * @return list<int>
     */
    public function getPlayerPosseDudeIds(Game $game, int $playerId): array
    {
        $leaderId = (int) $game->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0);
        $markId = (int) $game->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
        if ($playerId === $leaderId) {
            return $game->getPosseIds(Game::SHOOTOUT_LEADER_POSSE);
        }
        if ($playerId === $markId) {
            return $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE);
        }

        return [];
    }
}
