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
 * Hunter Protections (_24123) Controller Noon Boot — choose your dude without a control point here.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24123;

class State_highNoon24123 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24123,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24123',
            description: clienttranslate('${actplayer} must choose a Dude without a control point to boot'),
            descriptionMyTurn: clienttranslate('Hunter Protections') . clienttranslate(': ${you} must choose a Dude without a control point to boot'),
            transitions: [
                // WHY: Back returns to the Actin' action list (same as Yan Li's Tailoring _24112).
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
            States::HIGH_NOON_24123,
            'highNoon24123'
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
            States::HIGH_NOON_24123,
            'highNoon24123',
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
            States::HIGH_NOON_24123,
            'highNoon24123',
            $dudes[0]->Id
        );
    }

    /**
     * WHY CHOSEN_ACTION first: Hunter Protections has Quantity = 2, so two copies can be in play.
     * Match the copy the player picked in Actin' before falling back to the first one (see _24114).
     */
    private function findAction(): ?Action_24123
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $chosenId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');

        $fallback = null;
        foreach ($this->game->getAvailableNoonActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24123) {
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
                if ($action instanceof Action_24123) {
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
