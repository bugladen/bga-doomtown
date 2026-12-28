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
 * Winchester Model 1873 (_24160) — confirm boot host for +1 bullets and Stud.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24160;

class State_shootout24160 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::SHOOTOUT_24160,
            type: StateType::ACTIVE_PLAYER,
            name: 'shootout24160',
            description: clienttranslate('${actplayer} may boot this dude for +1 bullets and make them a stud'),
            descriptionMyTurn: clienttranslate('Winchester Model 1873') . clienttranslate(': ${you} may boot this dude for +1 bullets and make them a stud'),
            transitions: [
                'back' => States::SHOOTOUT_PLAYS,
                'next' => States::SHOOTOUT_PLAYS_CHECK,
                'end' => States::SHOOTOUT_END,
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
                'goodsId' => 0,
                'hostDudeId' => 0,
                'shootout' => $this->game->getShootoutClientState(),
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::SHOOTOUT_24160,
            'shootout24160'
        );
    }

    #[PossibleAction]
    public function actConfirm24160(): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveConfirm($this->game);
    }

    #[PossibleAction]
    public function actBack(): void
    {
        $this->game->actBack();
    }

    public function zombie(int $playerId): void
    {
        $action = $this->findAction();
        if ($action === null || !$action->isAvailableToPlayer($playerId, $this->game)) {
            $this->game->gamestate->nextState('back');
            return;
        }
        $action->resolveConfirm($this->game);
    }

    private function findAction(): ?Action_24160
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $chosenId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');

        // WHY: Check CHOSEN_ACTION first so two Winchesters in the same posse
        // resolve the exact copy the player clicked.
        if ($chosenId !== '') {
            foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
                foreach ($card->getActions() as $action) {
                    if ($action instanceof Action_24160 && $action->Id === $chosenId) {
                        return $action;
                    }
                }
            }
        }

        foreach ($this->game->getAvailableShootoutActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24160) {
                return $entry['action'];
            }
        }

        foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if ($action instanceof Action_24160) {
                    return $action;
                }
            }
        }

        return null;
    }
}
