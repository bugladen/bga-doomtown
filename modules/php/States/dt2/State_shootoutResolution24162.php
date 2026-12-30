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
 * LeMat Revolver (_24162) Resolution — confirm boot to raise hand rank (three pairs).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24162;

class State_shootoutResolution24162 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::SHOOTOUT_RESOLUTION_24162,
            type: StateType::ACTIVE_PLAYER,
            name: 'shootoutResolution24162',
            description: clienttranslate('${actplayer} may boot LeMat Revolver to raise their hand rank'),
            descriptionMyTurn: clienttranslate('LeMat Revolver') . clienttranslate(': ${you} may boot it to raise your hand rank'),
            transitions: [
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
                'cardId' => 0,
                'dudeId' => 0,
                'bullets' => 0,
                'shootout' => $this->game->getShootoutClientState(),
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::SHOOTOUT_RESOLUTION_24162,
            'shootoutResolution24162'
        );
    }

    #[PossibleAction]
    public function actConfirm24162(): void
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

    private function findAction(): ?Action_24162
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $chosenId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');
        if ($chosenId !== '') {
            foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
                $action = $card->getActionById($chosenId);
                if ($action instanceof Action_24162) {
                    return $action;
                }
            }
        }

        foreach ($this->game->getAvailableResolutionActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24162) {
                return $entry['action'];
            }
        }

        foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if ($action instanceof Action_24162) {
                    return $action;
                }
            }
        }

        return null;
    }
}
