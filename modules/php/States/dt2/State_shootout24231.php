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
 * Faster on the Draw (_24231) — choose your dude in this posse and an opposing dude.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24231;

class State_shootout24231 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::SHOOTOUT_24231,
            type: StateType::ACTIVE_PLAYER,
            name: 'shootout24231',
            description: clienttranslate('${actplayer} is resolving Faster on the Draw'),
            descriptionMyTurn: clienttranslate('Faster on the Draw') . clienttranslate(': ${you} must choose your dude and an opposing dude'),
            transitions: [
                'back' => States::SHOOTOUT_PLAYS,
                'next' => States::SHOOTOUT_PLAYS_CHECK,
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
                'ownDudeIds' => [],
                'opposingDudeIds' => [],
                'cardId' => 0,
                'shootout' => $this->game->getShootoutClientState(),
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::SHOOTOUT_24231,
            'shootout24231'
        );
    }

    #[PossibleAction]
    public function actConfirm24231(int $own_dude_id, int $target_dude_id): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveConfirm($this->game, $own_dude_id, $target_dude_id);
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
        $ownIds = $action->getOwnEligibleDudeIds($this->game, $playerId);
        $opposingIds = $action->getOpposingTargetDudeIds($this->game, $playerId);
        if (empty($ownIds) || empty($opposingIds)) {
            $this->game->gamestate->nextState('back');
            return;
        }
        $action->resolveConfirm($this->game, $ownIds[0], $opposingIds[0]);
    }

    private function findAction(): ?Action_24231
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $chosenId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');

        if ($chosenId !== '') {
            foreach ($this->game->getHandCardsWithActionsForPlayer($playerId) as $card) {
                foreach ($card->getActions() as $action) {
                    if ($action instanceof Action_24231 && $action->Id === $chosenId) {
                        return $action;
                    }
                }
            }
        }

        foreach ($this->game->getAvailableShootoutActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24231) {
                return $entry['action'];
            }
        }

        return null;
    }
}
