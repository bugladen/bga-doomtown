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
 * B & B Attorneys Controller Noon Boot — give or remove 1 bounty.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24113;

class State_highNoon24113Mode extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24113_MODE,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24113Mode',
            description: clienttranslate('${actplayer} must give or remove 1 bounty'),
            descriptionMyTurn: clienttranslate('B & B Attorneys') . clienttranslate(': ${you} must give or remove 1 bounty'),
            transitions: [
                // WHY: Back re-picks the Wanted dude (does not dump to Actin list).
                'back' => States::HIGH_NOON_24113,
                'next' => States::HIGH_NOON,
                'done' => States::HIGH_NOON_END,
            ],
            updateGameProgression: false,
            initialPrivate: null,
        );
    }

    public function getArgs(): array
    {
        $action = $this->findAction();
        if ($action === null) {
            return [
                'targetDudeId' => 0,
                'deedId' => 0,
                'bounty' => 0,
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::HIGH_NOON_24113_MODE,
            'highNoon24113Mode'
        );
    }

    #[PossibleAction]
    public function actAddBounty24113(): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveBountyMode($this->game, Action_24113::MODE_ADD);
    }

    #[PossibleAction]
    public function actRemoveBounty24113(): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveBountyMode($this->game, Action_24113::MODE_REMOVE);
    }

    #[PossibleAction]
    public function actBack(): void
    {
        $action = $this->findAction();
        $action?->clearTargetDude($this->game);
        // WHY: Do not call Game::actBack — that clears CHOSEN_ACTION and is meant
        // for leaving the Actin flow entirely. Re-pick target while staying in Actin'.
        $this->game->gamestate->nextState('back');
    }

    public function zombie(int $playerId): void
    {
        $action = $this->findAction();
        if ($action === null) {
            $this->game->gamestate->nextState('back');
            return;
        }
        // WHY: Prefer add — remove can clear Wanted; add is always legal on a Wanted dude.
        $action->resolveBountyMode($this->game, Action_24113::MODE_ADD);
    }

    private function findAction(): ?Action_24113
    {
        $playerId = (int) $this->game->getActivePlayerId();
        foreach ($this->game->getAvailableNoonActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24113) {
                return $entry['action'];
            }
        }

        foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if ($action instanceof Action_24113) {
                    return $action;
                }
            }
        }

        return null;
    }
}
