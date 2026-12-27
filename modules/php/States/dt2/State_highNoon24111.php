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
 * The Orphanage Controller Noon Boot — confirm shifting control and production.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24111;

class State_highNoon24111 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24111,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24111',
            description: clienttranslate('${actplayer} may boot The Orphanage to shift control and production'),
            descriptionMyTurn: clienttranslate('The Orphanage') . clienttranslate(': ${you} may boot it so all deeds with 2 or more control points get -1 control and +2 production until after the next Production phase'),
            transitions: [
                'back' => States::HIGH_NOON_ACTIN_CHOOSE_ACTION,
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
            return ['deedId' => 0];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::HIGH_NOON_24111,
            'highNoon24111'
        );
    }

    #[PossibleAction]
    public function actConfirm24111(): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveNoonBoot($this->game);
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
        $action->resolveNoonBoot($this->game);
    }

    private function findAction(): ?Action_24111
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $chosenId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');

        $fallback = null;
        foreach ($this->game->getAvailableNoonActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24111) {
                if ($chosenId !== '' && $entry['action']->Id === $chosenId) {
                    return $entry['action'];
                }
                $fallback ??= $entry['action'];
            }
        }
        if ($fallback !== null) {
            return $fallback;
        }

        // Used / already resolved mid-state: still need the Action instance.
        foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if ($action instanceof Action_24111) {
                    if ($chosenId !== '' && $action->Id === $chosenId) {
                        return $action;
                    }
                    $fallback ??= $action;
                }
            }
        }

        return $fallback;
    }
}
