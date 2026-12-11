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
 * Jessica Patchett — choose the mark when several opposing dudes tie for most bullets.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24090;

class State_highNoon24090 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24090,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24090',
            description: clienttranslate('${actplayer} must mark one of the opposing Dudes tied for the most bullets'),
            descriptionMyTurn: clienttranslate('Jessica Patchett') . clienttranslate(': ${you} must mark one of the opposing Dudes tied for the most bullets'),
            transitions: [
                // WHY: same exits as Mugging's boot state — beginJobAfterMarkEffects may skip
                // empty leader join windows and jump straight to oppose / check opposition.
                // No 'back': the Boot cost is already paid when the tie is presented.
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
            States::HIGH_NOON_24090,
            'highNoon24090'
        );
    }

    #[PossibleAction]
    public function actSelect24090Mark(int $dude_id): void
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

    private function findAction(): ?Action_24090
    {
        $action = $this->game->getActiveJobAction();

        return $action instanceof Action_24090 ? $action : null;
    }
}
