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
 * Kidnappin' — choose opposing Dude mark.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24235;

class State_highNoon24235 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24235,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24235',
            description: clienttranslate('${actplayer} must mark an opposing Dude for Kidnappin\''),
            descriptionMyTurn: clienttranslate('Kidnappin\'') . clienttranslate(': ${you} must mark an opposing Dude'),
            transitions: [
                'formLeaderPosse' => States::JOB_FORM_LEADER_POSSE,
                'formMarkPosse' => States::JOB_FORM_MARK_POSSE,
                'checkOpposition' => States::JOB_CHECK_OPPOSITION,
                'next' => States::HIGH_NOON,
                'back' => States::HIGH_NOON,
            ],
            updateGameProgression: false,
            initialPrivate: null,
        );
    }

    public function getArgs(): array
    {
        $action = $this->findAction();
        if ($action === null) {
            return ['markIds' => []];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::HIGH_NOON_24235,
            'highNoon24235'
        );
    }

    #[PossibleAction]
    public function actSelect24235Mark(int $dude_id): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveSelectMark($this->game, $dude_id);
    }

    public function zombie(int $playerId): void
    {
        $action = $this->findAction();
        if ($action === null) {
            $this->game->gamestate->nextState('back');
            return;
        }
        $marks = $this->game->getOpposingDudesForPlayer($playerId);
        if ($marks === []) {
            $this->game->gamestate->nextState('back');
            return;
        }
        $action->resolveSelectMark($this->game, $marks[0]->Id);
    }

    private function findAction(): ?Action_24235
    {
        $action = $this->game->getActiveJobAction();
        if ($action instanceof Action_24235) {
            return $action;
        }

        $playerId = (int) $this->game->getActivePlayerId();
        foreach ($this->game->getAvailableNoonActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24235) {
                return $entry['action'];
            }
        }

        return null;
    }
}
