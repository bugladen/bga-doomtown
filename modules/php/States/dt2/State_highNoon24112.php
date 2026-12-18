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
 * Yan Li's Tailoring (_24112) Controller Noon Boot — choose a Dude to get +1 influence.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24112;

class State_highNoon24112 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24112,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24112',
            description: clienttranslate('${actplayer} must choose a Dude to get +1 influence'),
            descriptionMyTurn: clienttranslate('Yan Li\'s Tailoring') . clienttranslate(': ${you} must choose a Dude to get +1 influence'),
            transitions: [
                // WHY: Back returns to the Actin' action list (7s choose-action pattern).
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
            States::HIGH_NOON_24112,
            'highNoon24112'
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
            States::HIGH_NOON_24112,
            'highNoon24112',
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
            States::HIGH_NOON_24112,
            'highNoon24112',
            $dudes[0]->Id
        );
    }

    private function findAction(): ?Action_24112
    {
        $playerId = (int) $this->game->getActivePlayerId();
        foreach ($this->game->getAvailableNoonActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24112) {
                return $entry['action'];
            }
        }

        // Used / already resolved mid-state: still need the Action instance.
        foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if ($action instanceof Action_24112) {
                    return $action;
                }
            }
        }

        return null;
    }
}
