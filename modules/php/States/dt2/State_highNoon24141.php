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
 * Railroad Station (_24141) Controller Noon Boot — choose your dude here and a destination.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24141;

class State_highNoon24141 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24141,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24141',
            description: clienttranslate('${actplayer} may move a dude from Railroad Station'),
            descriptionMyTurn: clienttranslate('Railroad Station') . clienttranslate(': ${you} must choose your dude here and a destination'),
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
            return [
                'deedId' => 0,
                'actinDudeIds' => [],
                'destinations' => [],
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::HIGH_NOON_24141,
            'highNoon24141'
        );
    }

    #[PossibleAction]
    public function actConfirm24141(int $dudeId, string $location): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveNoonMove($this->game, $dudeId, $location);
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
        $args = $action->getArgsFromAction($this->game, States::HIGH_NOON_24141, 'highNoon24141');
        $dudeIds = $args['actinDudeIds'] ?? [];
        $destinations = $args['destinations'] ?? [];
        if ($dudeIds === [] || $destinations === []) {
            $this->game->gamestate->nextState('back');
            return;
        }
        $action->resolveNoonMove(
            $this->game,
            (int) $dudeIds[0],
            (string) $destinations[0]['location']
        );
    }

    /**
     * WHY CHOSEN_ACTION first: Railroad Station has Quantity = 2, so two copies can be
     * in play under distinct owners. Match the copy the player picked in Actin'.
     */
    private function findAction(): ?Action_24141
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $chosenId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');

        $fallback = null;
        foreach ($this->game->getAvailableNoonActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24141) {
                if ($chosenId !== '' && $entry['action']->Id === $chosenId) {
                    return $entry['action'];
                }
                $fallback ??= $entry['action'];
            }
        }
        if ($fallback !== null) {
            return $fallback;
        }

        foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if ($action instanceof Action_24141) {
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
