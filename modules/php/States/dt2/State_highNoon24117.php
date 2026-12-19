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
 * Long Strides Ranch (_24117) step 1 — choose a Horse from your hand.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24117;

class State_highNoon24117 extends GameState
{
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24117,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24117',
            description: clienttranslate('${actplayer} must choose a Horse from hand'),
            descriptionMyTurn: clienttranslate('${you} must choose a Horse from hand'),
            transitions: [
                'dude' => States::HIGH_NOON_24117_DUDE,
                'back' => States::HIGH_NOON_ACTIN_CHOOSE_ACTION,
                'next' => States::HIGH_NOON,
                'done' => States::HIGH_NOON_END,
            ],
            updateGameProgression: false,
            initialPrivate: null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgs(): array
    {
        $action = $this->findAction();
        if ($action === null) {
            return ['deedId' => 0, '_private' => []];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::HIGH_NOON_24117,
            'highNoon24117'
        );
    }

    #[PossibleAction]
    public function actSelectHorse24117(int $card_id): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $action->resolveSelectHorse($this->game, $card_id);
    }

    #[PossibleAction]
    public function actBack(): void
    {
        $this->game->actBack();
    }

    public function zombie(int $playerId): void
    {
        $this->game->zombiePassHighNoon($playerId);
    }

    private function findAction(): ?Action_24117
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $chosenId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');
        $fallback = null;
        foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if ($action instanceof Action_24117) {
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
