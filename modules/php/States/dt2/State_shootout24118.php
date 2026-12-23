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
 * Shane & Graves Security (_24118) Controller Shootout — confirm adding a 2-stud Gunslinger token.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24118;

class State_shootout24118 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::SHOOTOUT_24118,
            type: StateType::ACTIVE_PLAYER,
            name: 'shootout24118',
            description: clienttranslate('${actplayer} may add a Gunslinger token to their posse'),
            descriptionMyTurn: clienttranslate('Shane & Graves Security') . clienttranslate(': ${you} may boot it to add a 2-stud Gunslinger token to your posse'),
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
                'deedId' => 0,
                'shootout' => $this->game->getShootoutClientState(),
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::SHOOTOUT_24118,
            'shootout24118'
        );
    }

    #[PossibleAction]
    public function actConfirm24118(): void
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

    private function findAction(): ?Action_24118
    {
        $playerId = (int) $this->game->getActivePlayerId();
        foreach ($this->game->getAvailableShootoutActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24118) {
                return $entry['action'];
            }
        }

        // Used / already resolved mid-state: still need the Action instance.
        foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if ($action instanceof Action_24118) {
                    return $action;
                }
            }
        }

        return null;
    }
}
