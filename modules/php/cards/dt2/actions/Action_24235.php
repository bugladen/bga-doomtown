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
 * Kidnappin' — Noon Job, Boot: Mark an opposing dude. Your posse must have more
 * total bullets than the marked dude. Give 1 bounty to each dude that joins your
 * posse during the job. If successful, discard the mark.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\HandAction;
use Bga\Games\doomtown\cards\dt2\_24235;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventActionTriggered;

class Action_24235 extends HandAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Kidnappin\'');
        $this->RequiresLeaderSelected = true;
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
        if (!$owner instanceof _24235) {
            return false;
        }

        return $game->getOpposingDudesForPlayer($playerId) !== [];
    }

    public function handleEvent(Event $event): void
    {
        parent::handleEvent($event);

        if (
            $event instanceof EventActionTriggered
            && $event->actionId === $this->Id
        ) {
            $transition = EventFactory::createTransitionEvent(
                $event->playerId,
                $event->cardId,
                '24235',
                $this->Id
            );
            $event->world->queueEvent($transition);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);
        $playerId = (int) $game->getActivePlayerId();

        if ($state === States::HIGH_NOON_24235) {
            $args['markIds'] = array_map(
                static fn(Dude $dude) => $dude->Id,
                $game->getOpposingDudesForPlayer($playerId)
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
            $game->getOpposingDudesForPlayer($playerId)
        );
        if (!in_array($markId, $eligible, true)) {
            throw new UserException(clienttranslate('That Dude is not a legal mark'));
        }

        $mark = $game->getCardObjectFromDb($markId);
        if (!$mark instanceof Dude) {
            throw new UserException(clienttranslate('That Dude is not a legal mark'));
        }

        $game->globals->set(Game::JOB_MARK_ID, $markId);
        $game->globals->set(Game::JOB_MARK_LOCATION, $mark->Location);

        $players = $game->loadPlayersBasicInfos();
        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} marks ${dude_inject_code} for Kidnappin\''),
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
     * "Your posse must have more total bullets than the marked dude."
     */
    public function isJobLeaderPosseValid(Game $game): bool
    {
        $markId = (int) $game->globals->get(Game::JOB_MARK_ID, 0);
        $mark = $markId > 0 ? $game->getCardObjectFromDb($markId) : null;
        if (!$mark instanceof Dude) {
            return false;
        }

        $markBullets = (int) $mark->ModifiedBullets;
        $posseBullets = 0;
        foreach ($game->getJobPosseIds(Game::JOB_LEADER_POSSE) as $dudeId) {
            $dude = $game->getCardObjectFromDb($dudeId);
            if ($dude instanceof Dude) {
                $posseBullets += (int) $dude->ModifiedBullets;
            }
        }

        return $posseBullets > $markBullets;
    }

    /**
     * "Give 1 bounty to each dude that joins your posse during the job."
     */
    public function onDudeJoinedLeaderJobPosse(Game $game, Dude $dude): void
    {
        $sourceCardId = (int) $game->globals->get(Game::JOB_CARD_ID, 0);
        $game->addBountyToDude($dude, 1, $sourceCardId);
    }

    /**
     * Refund the 1 bounty if a dude is removed from the leader's posse during formation.
     */
    public function onDudeLeftLeaderJobPosse(Game $game, Dude $dude): void
    {
        $sourceCardId = (int) $game->globals->get(Game::JOB_CARD_ID, 0);
        $game->setBountyOnDude($dude, max(0, (int) $dude->Bounty - 1), $sourceCardId);
    }

    /**
     * "If successful, discard the mark." Runs after the leader's posse went home.
     */
    public function resolveJobSuccess(Game $game): void
    {
        $leaderPlayerId = (int) $game->globals->get(Game::JOB_LEADER_PLAYER_ID, 0);
        $markId = (int) $game->globals->get(Game::JOB_MARK_ID, 0);
        $mark = $markId > 0 ? $game->getCardObjectFromDb($markId) : null;

        // WHY in-play check: the mark may already have left play during the job's shootout;
        // the rulebook only has the effect act on the mark "if still in play".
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
