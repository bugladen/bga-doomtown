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
 * Charlie's Place Controller Noon Boot — give +2 or -2 bullets.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24116;

class State_highNoon24116Mode extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24116_MODE,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24116Mode',
            description: clienttranslate('${actplayer} must choose +2 or -2 bullets'),
            descriptionMyTurn: clienttranslate('Charlie\'s Place') . clienttranslate(': ${you} must choose +2 or -2 bullets'),
            transitions: [
                // WHY: Back re-picks the dude at this location (does not dump to Actin list).
                'back' => States::HIGH_NOON_24116,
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
                'bullets' => 0,
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::HIGH_NOON_24116_MODE,
            'highNoon24116Mode'
        );
    }

    #[PossibleAction]
    public function actPlusBullets24116(): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveBulletsMode($this->game, Action_24116::MODE_PLUS);
    }

    #[PossibleAction]
    public function actMinusBullets24116(): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveBulletsMode($this->game, Action_24116::MODE_MINUS);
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
        $action->resolveBulletsMode($this->game, Action_24116::MODE_PLUS);
    }

    private function findAction(): ?Action_24116
    {
        $playerId = (int) $this->game->getActivePlayerId();
        foreach ($this->game->getAvailableNoonActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24116) {
                return $entry['action'];
            }
        }

        foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if ($action instanceof Action_24116) {
                    return $action;
                }
            }
        }

        return null;
    }
}
