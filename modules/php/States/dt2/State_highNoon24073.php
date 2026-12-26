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
 * Judge Harry Somerset — choose the wanted Dude to mark when several are legal.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24073;

class State_highNoon24073 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24073,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24073',
            description: clienttranslate('${actplayer} must mark a wanted Dude'),
            descriptionMyTurn: clienttranslate('Judge Harry Somerset') . clienttranslate(': ${you} must mark a wanted Dude'),
            transitions: [
                // WHY: same exits as Jessica's mark state — beginJobAfterMarkEffects may skip
                // empty leader join windows and jump straight to oppose / check opposition.
                // No 'back': the Boot cost is already paid when the pick is presented.
                'formLeaderPosse' => States::JOB_FORM_LEADER_POSSE,
                'formMarkPosse' => States::JOB_FORM_MARK_POSSE,
                'checkOpposition' => States::JOB_CHECK_OPPOSITION,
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
            States::HIGH_NOON_24073,
            'highNoon24073'
        );
    }

    #[PossibleAction]
    public function actSelect24073Mark(int $dude_id): void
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
            return;
        }
        $candidates = $action->getMarkCandidates($this->game, $playerId);
        if ($candidates === []) {
            return;
        }
        $action->resolveSelectMark($this->game, $candidates[0]->Id);
    }

    private function findAction(): ?Action_24073
    {
        $action = $this->game->getActiveJobAction();

        return $action instanceof Action_24073 ? $action : null;
    }
}
