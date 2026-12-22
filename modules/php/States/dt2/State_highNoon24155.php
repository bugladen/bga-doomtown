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
 * Mustang (_24155) Noon, Boot — choose a destination to move this dude (without booting).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24155;

class State_highNoon24155 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24155,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24155',
            description: clienttranslate('${actplayer} may choose a destination for Mustang'),
            descriptionMyTurn: clienttranslate('Mustang') . clienttranslate(': ${you} must choose a destination to move this dude'),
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
                'goodsId' => 0,
                'dudeId' => 0,
                'dude' => null,
                'destinations' => [],
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::HIGH_NOON_24155,
            'highNoon24155'
        );
    }

    #[PossibleAction]
    public function actConfirm24155(string $location): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveNoonMove($this->game, $location);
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
        $args = $action->getArgsFromAction($this->game, States::HIGH_NOON_24155, 'highNoon24155');
        $destinations = $args['destinations'] ?? [];
        if ($destinations === []) {
            $this->game->gamestate->nextState('back');
            return;
        }
        $action->resolveNoonMove($this->game, (string) $destinations[0]['location']);
    }

    private function findAction(): ?Action_24155
    {
        $playerId = (int) $this->game->getActivePlayerId();

        // WHY: Mustang is non-Unique — honor CHOSEN_ACTION so two copies on
        // different dudes resolve the exact copy the player clicked.
        $chosenId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');
        if ($chosenId !== '') {
            foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
                foreach ($card->getActions() as $action) {
                    if ($action instanceof Action_24155 && $action->Id === $chosenId) {
                        return $action;
                    }
                }
            }
        }

        foreach ($this->game->getAvailableNoonActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24155) {
                return $entry['action'];
            }
        }

        foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if ($action instanceof Action_24155) {
                    return $action;
                }
            }
        }

        return null;
    }
}
