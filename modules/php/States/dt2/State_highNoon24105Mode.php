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
 * The Mayor's Office Controller Noon Boot — give +1 or -1 influence.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24105;

class State_highNoon24105Mode extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24105_MODE,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24105Mode',
            description: clienttranslate('${actplayer} must choose +1 or -1 influence'),
            descriptionMyTurn: clienttranslate('The Mayor\'s Office') . clienttranslate(': ${you} must choose +1 or -1 influence'),
            transitions: [
                // WHY: Back re-picks the nearby dude (does not dump to Actin list).
                'back' => States::HIGH_NOON_24105,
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
                'influence' => 0,
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::HIGH_NOON_24105_MODE,
            'highNoon24105Mode'
        );
    }

    #[PossibleAction]
    public function actPlusInfluence24105(): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveInfluenceMode($this->game, Action_24105::MODE_PLUS);
    }

    #[PossibleAction]
    public function actMinusInfluence24105(): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveInfluenceMode($this->game, Action_24105::MODE_MINUS);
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
        $action->resolveInfluenceMode($this->game, Action_24105::MODE_PLUS);
    }

    private function findAction(): ?Action_24105
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $chosenActionId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');

        if ($chosenActionId !== '') {
            foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
                foreach ($card->getActions() as $action) {
                    if ($action instanceof Action_24105 && $action->Id === $chosenActionId) {
                        return $action;
                    }
                }
            }
        }

        foreach ($this->game->getAvailableNoonActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24105) {
                return $entry['action'];
            }
        }

        foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if ($action instanceof Action_24105) {
                    return $action;
                }
            }
        }

        return null;
    }
}
