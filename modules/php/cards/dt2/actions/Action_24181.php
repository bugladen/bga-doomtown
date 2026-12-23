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
 * Soul Blast — Shootout Hex X, Boot: target opposing dude (X = grit).
 * Success → home booted; by 6+ → ace; fail → boot the Huckster.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Joker;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24181;

class Action_24181 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Soul Blast');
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
        if (!$owner instanceof _24181 || $owner->Booted) {
            return false;
        }

        $host = $this->getHostDude($game);
        if ($host === null || (int) $host->ControllerId !== $playerId) {
            return false;
        }
        if ($host->getKeywordRating('Huckster') === null) {
            return false;
        }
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

        $args['spellId'] = $this->OwnerId;
        $args['hostDudeId'] = $host?->Id ?? 0;
        $args['shootout'] = $game->getShootoutClientState();

        if ($state === States::SHOOTOUT_24181) {
            $args['opposingDudeIds'] = $this->getOpposingTargetIds($game, $playerId);
        }

        if ($state === States::SHOOTOUT_24181_JOKER) {
            $pullId = (int) $game->globals->get(Game::PULL_CARD_ID, 0);
            $args['pullCardId'] = $pullId;
            $targetId = (int) $game->globals->get(Game::SHOOTOUT_ABILITY_TARGET_ID, 0);
            $target = $targetId > 0 ? $game->getCardObjectFromDb($targetId) : null;
            $args['targetDudeId'] = $target instanceof Dude ? $target->Id : 0;
            $args['difficulty'] = $target instanceof Dude ? $target->getGrit($game, $playerId) : 0;
        }

        return $args;
    }

    /**
     * Confirm opposing target: boot Hex (cost), pull, then skill-test or joker step.
     */
    public function resolveConfirmTarget(Game $game, int $targetDudeId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24181 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $host = $this->getHostDude($game);
        if ($host === null || !$game->isDudeInPlayerPosse($host->Id, $playerId)) {
            throw new UserException(clienttranslate('This Huckster must be in your posse'));
        }
        if ($host->getKeywordRating('Huckster') === null) {
            throw new UserException(clienttranslate('This dude must have the Huckster skill'));
        }

        if (!in_array($targetDudeId, $this->getOpposingTargetIds($game, $playerId), true)) {
            throw new UserException(clienttranslate('Choose an opposing Dude'));
        }

        $target = $game->getCardObjectFromDb($targetDudeId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('Choose an opposing Dude'));
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        $game->globals->set(Game::SHOOTOUT_ABILITY_TARGET_ID, $targetDudeId);

        // WHY: Dedicated notif (not plain message) so clients can sync a
        // shootout-panel bolt FX from the Hex attach face to the target Dude.
        $game->notifyAllPlayers(
            'cast24181',
            clienttranslate('${player_name} casts ${spell_inject_code} at ${dude_inject_code} (grit ${grit})'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'spell_id' => $owner->Id,
                'dude_id' => $target->Id,
                'spell_inject_code' => $owner->getInjectCode(),
                'dude_inject_code' => $target->getInjectCode(),
                'grit' => $target->getGrit($game, $playerId),
            ]
        );

        // WHY: Boot is a printed cost — pay before the skill-test pull.
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        // WHY: Log skill test + needed pull value immediately BEFORE cardPulled
        // (via startSkillPull) so if a Joker is pulled, the player sees the target value in the log.
        $pull = $game->startSkillPull($playerId, $host, 'Huckster', $target->getGrit($game, $playerId));

        if ($pull instanceof Joker) {
            $game->gamestate->nextState('joker');
            return;
        }

        $pullValue = (int) ($pull->Rank ?? 0);
        $this->finishCast($game, $pullValue);
    }

    /**
     * After a Joker pull: apply chosen value 1–13 and finish the cast.
     */
    public function resolveJokerValue(Game $game, int $value): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }
        if ($value < 1 || $value > 13) {
            throw new UserException(clienttranslate('Choose a value from 1 to 13'));
        }

        $pullId = (int) $game->globals->get(Game::PULL_CARD_ID, 0);
        $pull = $pullId > 0 ? $game->getCardObjectFromDb($pullId) : null;
        if (!$pull instanceof Joker) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();
        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} sets the Joker pull to value ${value}'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'value' => $value,
            ]
        );

        $this->finishCast($game, $value);
    }

    /**
     * Complete skill test + printed success/fail effects; mark Used; advance.
     */
    public function finishCast(Game $game, int $pullValue): void
    {
        $playerId = (int) $game->getActivePlayerId();
        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24181) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $host = $this->getHostDude($game);
        if ($host === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $targetId = (int) $game->globals->get(Game::SHOOTOUT_ABILITY_TARGET_ID, 0);
        $target = $targetId > 0 ? $game->getCardObjectFromDb($targetId) : null;
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('Choose an opposing Dude'));
        }

        $difficulty = $target->getGrit($game, $playerId);
        $result = $game->resolveSkillTest($host, 'Huckster', $difficulty, $pullValue);

        $pullId = (int) $game->globals->get(Game::PULL_CARD_ID, 0);
        if ($pullId > 0) {
            $pull = $game->getCardObjectFromDb($pullId);
            if ($pull !== null) {
                $game->finishPull($playerId, $pull);
            }
            $game->globals->set(Game::PULL_CARD_ID, 0);
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} skill test: ${total} vs ${difficulty} (${outcome})'),
            [
                'i18n' => ['outcome'],
                'player_id' => $playerId,
                'player_name' => $playerName,
                'total' => $result['total'],
                'difficulty' => $difficulty,
                'outcome' => $result['success']
                    ? clienttranslate('success')
                    : clienttranslate('failure'),
            ]
        );

        $ended = false;

        if ($result['success']) {
            if ($result['margin'] >= 6) {
                $ended = $game->aceOpposingDudeByAbility($target);
                $game->notifyAllPlayers(
                    'message',
                    clienttranslate('${spell_inject_code} aces ${dude_inject_code} (succeeded by ${margin})'),
                    [
                        'spell_inject_code' => $owner->getInjectCode(),
                        'dude_inject_code' => $target->getInjectCode(),
                        'margin' => $result['margin'],
                    ]
                );
            } else {
                $ended = $game->sendOpposingDudeHomeBootedByAbility(
                    $target,
                    clienttranslate('is sent home booted by Soul Blast')
                );
            }
        } else {
            // Fail: boot this Huckster (Hex already booted as cost).
            $game->world->queueEvent(
                EventFactory::createCardBootedEvent($playerId, $host->Id, $owner->Id, $this->Id)
            );
            $game->world->runEvents(true);
        }

        $game->world->buildWorld();
        $owner = $game->getCardObjectFromDb($owner->Id);
        if (!$owner instanceof _24181) {
            throw new UserException(clienttranslate('That Action is not available'));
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

        // WHY: Shared Hex-cast event so Dude Reacts (Dave) are not hard-coded here.
        $game->finishShootoutHexCast(
            $playerId,
            $host->Id,
            $owner->Id,
            (bool) $result['success'],
            (int) $result['margin'],
            $ended
        );
    }

    public function getHostDude(Game $game): ?Dude
    {
        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24181) {
            return null;
        }
        if (preg_match('/^Dude-(\d+)$/', $owner->Location, $m) !== 1) {
            return null;
        }
        $host = $game->getCardObjectFromDb((int) $m[1]);

        return $host instanceof Dude ? $host : null;
    }

    /**
     * @return list<int>
     */
    public function getOpposingTargetIds(Game $game, int $playerId): array
    {
        $ids = [];
        foreach ($game->getOpposingPosseDudeIds($playerId) as $dudeId) {
            $card = $game->getCardObjectFromDb((int) $dudeId);
            if ($card instanceof Dude && $game->canOpposingShootoutAbilityAffectDude($card, $playerId)) {
                $ids[] = $card->Id;
            }
        }

        return $ids;
    }
}
