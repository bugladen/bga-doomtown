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
 * The Mayor's Office Controller Noon Boot — choose a nearby Dude.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24105;

class State_highNoon24105 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24105,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24105',
            description: clienttranslate('${actplayer} must choose a nearby Dude for The Mayor\'s Office'),
            descriptionMyTurn: clienttranslate('The Mayor\'s Office') . clienttranslate(': ${you} must choose a nearby Dude'),
            transitions: [
                'back' => States::HIGH_NOON_ACTIN_CHOOSE_ACTION,
                'mode' => States::HIGH_NOON_24105_MODE,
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
            return ['actinDudeIds' => [], 'deedId' => 0];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::HIGH_NOON_24105,
            'highNoon24105'
        );
    }

    #[PossibleAction]
    public function actSelectActinDude(int $dude_id): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->actFromActionWithId(
            $this->game,
            States::HIGH_NOON_24105,
            'highNoon24105',
            $dude_id
        );
    }

    #[PossibleAction]
    public function actBack(): void
    {
        $this->game->actBack();
    }

    public function zombie(int $playerId): void
    {
        $action = $this->findAction();
        if ($action === null) {
            $this->game->gamestate->nextState('back');
            return;
        }
        $dudes = $action->getEligibleTargets($this->game);
        if ($dudes === []) {
            $this->game->gamestate->nextState('back');
            return;
        }
        $action->actFromActionWithId(
            $this->game,
            States::HIGH_NOON_24105,
            'highNoon24105',
            $dudes[0]->Id
        );
    }

    private function findAction(): ?Action_24105
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $chosenActionId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');

        if ($chosenActionId !== '') {
            foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
                foreach ($card->getActions() as $action) {
                    if ($action instanceof Action_24105 && $action->Id === $chosenActionId) {
                        return $action;
                    }
                }
            }
        }

        foreach ($this->game->getAvailableNoonActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24105) {
                return $entry['action'];
            }
        }

        // Used / already resolved mid-state: still need the Action instance.
        foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if ($action instanceof Action_24105) {
                    return $action;
                }
            }
        }

        return null;
    }
}
