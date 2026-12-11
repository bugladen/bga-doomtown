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
 * Jessica Patchett — Noon Job, Boot: mark the opposing dude with the highest bullets
 * (her controller breaks ties). If the job is successful, ace the mark.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24090;

class Action_24090 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Job: ace the opposing dude with the most bullets');
    }

    public function isJob(): bool
    {
        return true;
    }

    // WHY: "Noon Job, Boot:" — rulebook Jobs step 2: the leader (here always Jessica,
    // because the Job is printed on her) boots to pay the cost.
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
        if (!$owner instanceof _24090) {
            return false;
        }
        // Rulebook: the leader must be unbooted to start a job (and Boot is her cost).
        if ($owner->Booted) {
            return false;
        }
        // WHY: Deck-synced Location — a Dude in hand / discard has no Noon abilities.
        if (!$game->isValidPlayLocation($owner->Location)) {
            return false;
        }

        return $this->getMarkCandidates($game, $playerId) !== [];
    }

    /**
     * Opposing dudes tied for the highest bullets.
     *
     * WHY ModifiedBullets: "highest bullets" is the current value (attachments, effects),
     * not the printed number. WHY getOpposingDudesForPlayer: "opposing" outside a
     * shootout = any opponent-controlled dude (rules-team ruling, see opposing-keyword rule).
     *
     * @return list<Dude>
     */
    public function getMarkCandidates(Game $game, int $playerId): array
    {
        $opposing = $game->getOpposingDudesForPlayer($playerId);
        if ($opposing === []) {
            return [];
        }

        $highest = max(array_map(static fn(Dude $d) => (int) $d->ModifiedBullets, $opposing));

        return array_values(array_filter(
            $opposing,
            static fn(Dude $d) => (int) $d->ModifiedBullets === $highest
        ));
    }

    /**
     * Started by FrameworkActionsTrait::startInPlayJob after announce + Boot cost.
     * A single highest-bullets dude is marked automatically; a tie goes to the
     * controller's pick (State_highNoon24090).
     */
    public function beginJob(Game $game): void
    {
        $playerId = (int) $game->getActivePlayerId();
        $candidates = $this->getMarkCandidates($game, $playerId);
        if ($candidates === []) {
            throw new UserException(clienttranslate('There is no opposing dude to mark'));
        }

        if (count($candidates) === 1) {
            $this->applyMark($game, $playerId, $candidates[0]);
            return;
        }

        $game->gamestate->nextState('24090');
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state === States::HIGH_NOON_24090) {
            $playerId = (int) $game->getActivePlayerId();
            $args['markIds'] = array_map(
                static fn(Dude $dude) => $dude->Id,
                $this->getMarkCandidates($game, $playerId)
            );
        }

        return $args;
    }

    /**
     * Tie-break pick (state highNoon24090).
     */
    public function resolveSelectMark(Game $game, int $markId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        // WHY validate against the tie set first: a legal-but-lower-bullets opposing dude
        // must be rejected, and bogus ids must fail before any DB load.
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

    private function applyMark(Game $game, int $playerId, Dude $mark): void
    {
        $game->globals->set(Game::JOB_MARK_ID, $mark->Id);
        $game->globals->set(Game::JOB_MARK_LOCATION, $mark->Location);

        $players = $game->loadPlayersBasicInfos();
        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} marks ${dude_inject_code}, the opposing dude with the most bullets'),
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
     * "If the job is successful, ace the mark." Runs after the leader's posse went home.
     */
    public function resolveJobSuccess(Game $game): void
    {
        $leaderPlayerId = (int) $game->globals->get(Game::JOB_LEADER_PLAYER_ID, 0);
        $markId = (int) $game->globals->get(Game::JOB_MARK_ID, 0);
        $mark = $markId > 0 ? $game->getCardObjectFromDb($markId) : null;

        // WHY in-play check: the mark may already have died in the job's shootout; the
        // rulebook only has the effect act on the mark "if still in play".
        if ($mark instanceof Dude && $game->isValidPlayLocation($mark->Location)) {
            $game->aceDudeFromPlayByEffect(
                $mark,
                $leaderPlayerId,
                (int) $game->globals->get(Game::JOB_CARD_ID, 0)
            );
        }

        $game->finishJobAfterSuccessEffects();
    }
}
