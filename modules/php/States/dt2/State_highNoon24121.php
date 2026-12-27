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
 * Nickel Night Inn (_24121) Controller Noon Boot — choose a nearby Dude of value 3 or less to boot.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24121;

class State_highNoon24121 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24121,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24121',
            description: clienttranslate('${actplayer} must choose a nearby Dude of value 3 or less to boot'),
            descriptionMyTurn: clienttranslate('Nickel Night Inn') . clienttranslate(': ${you} must choose a nearby Dude of value 3 or less to boot'),
            transitions: [
                // WHY: Back returns to the Actin' action list (same as Hunter Protections _24123).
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
            return ['actinDudeIds' => [], 'deedId' => 0];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::HIGH_NOON_24121,
            'highNoon24121'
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
            States::HIGH_NOON_24121,
            'highNoon24121',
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
            States::HIGH_NOON_24121,
            'highNoon24121',
            $dudes[0]->Id
        );
    }

    /**
     * WHY CHOSEN_ACTION first: Nickel Night Inn has Quantity = 2, so two copies can be in play.
     * Match the copy the player picked in Actin' before falling back to the first one (see _24114).
     */
    private function findAction(): ?Action_24121
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $chosenId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');

        $fallback = null;
        foreach ($this->game->getAvailableNoonActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24121) {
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
                if ($action instanceof Action_24121) {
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
