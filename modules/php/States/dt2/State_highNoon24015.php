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
 * Asakichi Cooke (_24015) Noon — discard a card to move one of your other dudes
 * from this location (without booting, even if booted).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24015;

class State_highNoon24015 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24015,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24015',
            description: clienttranslate('${actplayer} may discard a card to move another dude with Asakichi Cooke'),
            descriptionMyTurn: clienttranslate('Asakichi Cooke') . clienttranslate(': ${you} must choose a card to discard, another dude here, and a destination'),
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
                'sourceId' => 0,
                'actinDudeIds' => [],
                'destinations' => [],
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::HIGH_NOON_24015,
            'highNoon24015'
        );
    }

    #[PossibleAction]
    public function actConfirm24015(int $discardCardId, int $dudeId, string $location): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveNoonMove($this->game, $discardCardId, $dudeId, $location);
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
        $handIds = $action->getHandCardIds($this->game, $playerId);
        $args = $action->getArgsFromAction($this->game, States::HIGH_NOON_24015, 'highNoon24015');
        $dudeIds = $args['actinDudeIds'] ?? [];
        $destinations = $args['destinations'] ?? [];
        if ($handIds === [] || $dudeIds === [] || $destinations === []) {
            $this->game->gamestate->nextState('back');
            return;
        }
        $action->resolveNoonMove(
            $this->game,
            (int) $handIds[0],
            (int) $dudeIds[0],
            (string) $destinations[0]['location']
        );
    }

    private function findAction(): ?Action_24015
    {
        $playerId = (int) $this->game->getActivePlayerId();

        $chosenId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');
        if ($chosenId !== '') {
            foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
                foreach ($card->getActions() as $action) {
                    if ($action instanceof Action_24015 && $action->Id === $chosenId) {
                        return $action;
                    }
                }
            }
        }

        foreach ($this->game->getAvailableNoonActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24015) {
                return $entry['action'];
            }
        }

        foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if ($action instanceof Action_24015) {
                    return $action;
                }
            }
        }

        return null;
    }
}
