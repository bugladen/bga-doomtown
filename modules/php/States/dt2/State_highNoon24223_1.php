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
 * Belligerence (_24223) Ability 1 — choose a wanted Dude to get +1 bullets and +1 influence until Noon next turn.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\IHasActions;
use Bga\Games\doomtown\cards\dt2\actions\Action_24223_1;

class State_highNoon24223_1 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24223_1,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24223_1',
            description: clienttranslate('${actplayer} must choose a wanted Dude'),
            descriptionMyTurn: clienttranslate('Belligerence') . clienttranslate(': ${you} must choose a wanted Dude for +1 bullets and +1 influence until Noon next turn'),
            transitions: [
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
            return ['actinDudeIds' => []];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::HIGH_NOON_24223_1,
            'highNoon24223_1'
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
            States::HIGH_NOON_24223_1,
            'highNoon24223_1',
            $dude_id
        );
    }

    public function zombie(int $playerId): void
    {
        $action = $this->findAction();
        if ($action === null) {
            $this->game->advanceHighNoonAfterPlay();
            return;
        }
        $dudes = $action->getEligibleTargets($this->game);
        if ($dudes === []) {
            $this->game->advanceHighNoonAfterPlay();
            return;
        }
        $action->actFromActionWithId(
            $this->game,
            States::HIGH_NOON_24223_1,
            'highNoon24223_1',
            $dudes[0]->Id
        );
    }

    private function findAction(): ?Action_24223_1
    {
        $cardId = (int) $this->game->globals->get(Game::JOB_CARD_ID, 0);
        $actionId = (string) $this->game->globals->get(Game::JOB_ACTION_ID, '');
        if ($cardId <= 0 || $actionId === '') {
            return null;
        }
        $card = $this->game->getCardObjectFromDb($cardId);
        if (!$card instanceof IHasActions) {
            return null;
        }
        $action = $card->getActionById($actionId);
        return $action instanceof Action_24223_1 ? $action : null;
    }
}
