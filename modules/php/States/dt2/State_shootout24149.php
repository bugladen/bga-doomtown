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
 * Bowie Knife (_24149) — choose a dude in your posse to attach the knife.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24149;

class State_shootout24149 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::SHOOTOUT_24149,
            type: StateType::ACTIVE_PLAYER,
            name: 'shootout24149',
            description: clienttranslate('${actplayer} may attach Bowie Knife to a dude in their posse'),
            descriptionMyTurn: clienttranslate('Bowie Knife') . clienttranslate(': ${you} may attach it to a dude in your posse'),
            transitions: [
                'back' => States::SHOOTOUT_PLAYS,
                'next' => States::SHOOTOUT_PLAYS_CHECK,
                'end' => States::SHOOTOUT_END,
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
                'dudeIds' => [],
                'cardId' => 0,
                'cost' => 0,
                'shootout' => $this->game->getShootoutClientState(),
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::SHOOTOUT_24149,
            'shootout24149'
        );
    }

    #[PossibleAction]
    public function actSelect24149(int $dude_id): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveAttach($this->game, $dude_id);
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
        $ids = $action->getEligibleHostDudeIds($this->game, $playerId);
        if ($ids === []) {
            $this->game->gamestate->nextState('back');
            return;
        }
        $action->resolveAttach($this->game, $ids[0]);
    }

    private function findAction(): ?Action_24149
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $chosenId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');

        // WHY: Check CHOSEN_ACTION first so two copies in hand resolve the exact card clicked.
        if ($chosenId !== '') {
            foreach ($this->game->getHandGoodsWithActionsForPlayer($playerId) as $card) {
                foreach ($card->getActions() as $action) {
                    if ($action instanceof Action_24149 && $action->Id === $chosenId) {
                        return $action;
                    }
                }
            }
        }

        foreach ($this->game->getAvailableShootoutActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24149) {
                return $entry['action'];
            }
        }

        return null;
    }
}
