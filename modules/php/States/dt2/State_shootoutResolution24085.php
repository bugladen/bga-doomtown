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
 * Baker Andrews Resolution — confirm bounty for +1 hand rank on a cheatin' hand.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24085;

class State_shootoutResolution24085 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::SHOOTOUT_RESOLUTION_24085,
            type: StateType::ACTIVE_PLAYER,
            name: 'shootoutResolution24085',
            description: clienttranslate('${actplayer} may give Baker Andrews 1 bounty to raise their hand rank'),
            descriptionMyTurn: clienttranslate('Baker Andrews') . clienttranslate(': ${you} may give him 1 bounty to raise your hand rank'),
            transitions: [
                // WHY: Back returns to the Resolution pass/play hub (Allie Actin pattern).
                'back' => States::SHOOTOUT_RESOLUTION,
                'next' => States::SHOOTOUT_RESOLUTION_CHECK,
                'done' => States::SHOOTOUT_COMPARE,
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
                'dudeId' => 0,
                'shootout' => $this->game->getShootoutClientState(),
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::SHOOTOUT_RESOLUTION_24085,
            'shootoutResolution24085'
        );
    }

    #[PossibleAction]
    public function actConfirm24085(): void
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
        $this->game->actBack();
    }

    public function zombie(int $playerId): void
    {
        $action = $this->findAction();
        if ($action === null || !$action->isAvailableToPlayer($playerId, $this->game)) {
            $this->game->gamestate->nextState('back');
            return;
        }
        $action->resolveResolution($this->game);
    }

    private function findAction(): ?Action_24085
    {
        $playerId = (int) $this->game->getActivePlayerId();
        foreach ($this->game->getAvailableResolutionActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24085) {
                return $entry['action'];
            }
        }

        // Used / already resolved mid-state: still need the Action instance.
        foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if ($action instanceof Action_24085) {
                    return $action;
                }
            }
        }

        return null;
    }
}
