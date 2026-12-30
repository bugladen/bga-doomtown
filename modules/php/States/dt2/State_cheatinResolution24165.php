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
 * Quickdraw Handgun (_24165) Cheatin' Resolution — confirm boot to exchange draw hands
 * (Shootout or Gamblin').
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24165;

class State_cheatinResolution24165 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::CHEATIN_RESOLUTION_24165,
            type: StateType::ACTIVE_PLAYER,
            name: 'cheatinResolution24165',
            description: clienttranslate('${actplayer} may boot Quickdraw Handgun to exchange draw hands'),
            descriptionMyTurn: clienttranslate('Quickdraw Handgun') . clienttranslate(': ${you} may boot it to exchange draw hands'),
            transitions: [
                'back' => States::SHOOTOUT_RESOLUTION,
                'back_gamblin' => States::GAMBLIN_CHEATIN_RESOLUTION,
                'next' => States::SHOOTOUT_RESOLUTION_CHECK,
                'end' => States::SHOOTOUT_END,
                'next_gamblin' => States::GAMBLIN_CHEATIN_RESOLUTION_NEXT,
            ],
            updateGameProgression: false,
            initialPrivate: null,
        );
    }

    public function getArgs(): array
    {
        $action = $this->findAction();
        if ($action === null) {
            $mode = Action_24165::getMode($this->game);

            return [
                'cardId' => 0,
                'dudeId' => 0,
                'mode' => $mode,
                'shootout' => $mode === 'shootout' ? $this->game->getShootoutClientState() : null,
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::CHEATIN_RESOLUTION_24165,
            'cheatinResolution24165'
        );
    }

    #[PossibleAction]
    public function actConfirm24165(): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveResolution($this->game);
    }

    #[PossibleAction]
    public function actBack(): void
    {
        if (Action_24165::getMode($this->game) === 'shootout') {
            $this->game->actBack();
            return;
        }
        $this->game->globals->set(Game::CHOSEN_ACTION, '');
        $this->game->gamestate->nextState('back_gamblin');
    }

    public function zombie(int $playerId): void
    {
        $action = $this->findAction();
        if ($action === null || !$action->isAvailableToPlayer($playerId, $this->game)) {
            $this->game->globals->set(Game::CHOSEN_ACTION, '');
            $this->game->gamestate->nextState(
                Action_24165::getMode($this->game) === 'shootout' ? 'back' : 'back_gamblin'
            );
            return;
        }
        $action->resolveResolution($this->game);
    }

    private function findAction(): ?Action_24165
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $chosenId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');
        if ($chosenId !== '') {
            foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
                $action = $card->getActionById($chosenId);
                if ($action instanceof Action_24165) {
                    return $action;
                }
            }
        }

        $available = Action_24165::getMode($this->game) === 'shootout'
            ? $this->game->getAvailableResolutionActionsForPlayer($playerId)
            : $this->game->getAvailableGamblinCheatinResolutionActionsForPlayer($playerId);
        foreach ($available as $entry) {
            if ($entry['action'] instanceof Action_24165) {
                return $entry['action'];
            }
        }

        return null;
    }
}
