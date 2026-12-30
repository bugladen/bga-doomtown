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
 * Point Blank (_24257) Resolution — choose a non-token stud dude in this posse to boot.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24257;

class State_shootoutResolution24257 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::SHOOTOUT_RESOLUTION_24257,
            type: StateType::ACTIVE_PLAYER,
            name: 'shootoutResolution24257',
            description: clienttranslate('${actplayer} is resolving Point Blank'),
            descriptionMyTurn: clienttranslate('Point Blank') . clienttranslate(': ${you} must choose a non-token stud dude in this posse'),
            transitions: [
                'back' => States::SHOOTOUT_RESOLUTION,
                'ace' => States::SHOOTOUT_RESOLUTION_24257_ACE,
                'next' => States::SHOOTOUT_RESOLUTION_CHECK,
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
                'dudeIds' => [],
                'cardId' => 0,
                'shootout' => $this->game->getShootoutClientState(),
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::SHOOTOUT_RESOLUTION_24257,
            'shootoutResolution24257'
        );
    }

    #[PossibleAction]
    public function actConfirm24257(int $dude_id): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveConfirm($this->game, $dude_id);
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
        $ids = $action->getEligibleStudDudeIds($this->game, $playerId);
        if ($ids === []) {
            $this->game->gamestate->nextState('back');
            return;
        }
        $action->resolveConfirm($this->game, $ids[0]);
    }

    private function findAction(): ?Action_24257
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $chosenId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');

        if ($chosenId !== '') {
            foreach ($this->game->getHandCardsWithActionsForPlayer($playerId) as $card) {
                foreach ($card->getActions() as $action) {
                    if ($action instanceof Action_24257 && $action->Id === $chosenId) {
                        return $action;
                    }
                }
            }
        }

        foreach ($this->game->getAvailableResolutionActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24257) {
                return $entry['action'];
            }
        }

        return null;
    }
}
