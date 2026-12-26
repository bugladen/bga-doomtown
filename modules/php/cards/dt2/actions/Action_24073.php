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
 * Judge Harry Somerset (Exp.1) — Noon Job, Boot: Mark a wanted dude. A 2-stud
 * Gunslinger token enters play booted and joins your posse. If successful, discard the mark.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24073;

class Action_24073 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Job: mark a wanted dude');
    }

    public function isJob(): bool
    {
        return true;
    }

    // WHY: "Noon Job, Boot:" — rulebook Jobs step 2: the leader boots to pay the cost.
    public function bootsLeaderToStart(): bool
    {
        return true;
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24073) {
            return false;
        }
        if ($owner->Booted) {
            return false;
        }
        if (!$game->isValidPlayLocation($owner->Location)) {
            return false;
        }

        return $this->getMarkCandidates($game, $playerId) !== [];
    }

    /**
     * In-play wanted dudes Harry may mark.
     *
     * WHY any controller: the printed text is "a wanted dude", not "opposing".
     * WHY exclude the leader: Harry must lead the job; he cannot also be the mark.
     *
     * @return list<Dude>
     */
    public function getMarkCandidates(Game $game, int $playerId): array
    {
        $owner = $this->getOwningCard($game);
        $leaderId = $owner instanceof Dude ? $owner->Id : 0;
        $marks = [];
        foreach ($game->getAllInPlayDudes() as $dude) {
            if ($dude->Id === $leaderId) {
                continue;
            }
            if ((int) $dude->Bounty <= 0) {
                continue;
            }
            if (!$game->isValidPlayLocation($dude->Location)) {
                continue;
            }
            $marks[] = $dude;
        }
        unset($playerId);

        return $marks;
    }

    /**
     * Started by FrameworkActionsTrait::startInPlayJob after announce + Boot cost.
     * A single wanted dude is marked automatically; several go to State_highNoon24073.
     */
    public function beginJob(Game $game): void
    {
        $playerId = (int) $game->getActivePlayerId();
        $candidates = $this->getMarkCandidates($game, $playerId);
        if ($candidates === []) {
            throw new UserException(clienttranslate('There is no wanted dude to mark'));
        }

        if (count($candidates) === 1) {
            $this->applyMark($game, $playerId, $candidates[0]);
            return;
        }

        $game->gamestate->nextState('24073');
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state === States::HIGH_NOON_24073) {
            $playerId = (int) $game->getActivePlayerId();
            $args['markIds'] = array_map(
                static fn(Dude $dude) => $dude->Id,
                $this->getMarkCandidates($game, $playerId)
            );
        }

        return $args;
    }

    public function resolveSelectMark(Game $game, int $markId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $eligible = array_map(
            static fn(Dude $dude) => $dude->Id,
            $this->getMarkCandidates($game, $playerId)
        );
        if (!in_array($markId, $eligible, true)) {
            throw new UserException(clienttranslate('That Dude is not a legal mark'));
        }

        $mark = $game->getCardObjectFromDb($markId);
        if (!$mark instanceof Dude) {
            throw new UserException(clienttranslate('That Dude is not a legal mark'));
        }

        $this->applyMark($game, $playerId, $mark);
    }

    /**
     * "A 2-stud Gunslinger token enters play booted and joins your posse."
     * Runs after the leader posse is seeded and before join windows / the move to the mark.
     */
    public function onJobLeaderPosseStarted(Game $game): void
    {
        $playerId = (int) $game->globals->get(Game::JOB_LEADER_PLAYER_ID, 0);
        $game->spawnGunslingerTokenInJobLeaderPosse($playerId);
    }

    private function applyMark(Game $game, int $playerId, Dude $mark): void
    {
        $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
        $game->globals->set(Game::JOB_MARK_LOCATION, $mark->Location);

        $players = $game->loadPlayersBasicInfos();
        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} marks ${dude_inject_code}, a wanted dude'),
            [
                'player_id' => $playerId,
                'player_name' => $players[$playerId]['player_name'] ?? '',
                'dude_inject_code' => $mark->getInjectCode(),
            ]
        );
        $game->announceJobMark($mark);

        $game->beginJobAfterMarkEffects();
    }

    /**
     * "If successful, discard the mark." Runs after the leader's posse went home.
     */
    public function resolveJobSuccess(Game $game): void
    {
        $leaderPlayerId = (int) $game->globals->get(Game::JOB_LEADER_PLAYER_ID, 0);
        $markId = (int) $game->globals->get(Game::JOB_MARK_ID, 0);
        $mark = $markId > 0 ? $game->getCardObjectFromDb($markId) : null;

        // WHY in-play check: the mark may already have left play during the job's shootout.
        if ($mark instanceof Dude && $game->isValidPlayLocation($mark->Location)) {
            $game->discardDudeFromPlayByEffect(
                $mark,
                $leaderPlayerId,
                (int) $game->globals->get(Game::JOB_CARD_ID, 0)
            );
        }

        $game->finishJobAfterSuccessEffects();
    }
}
