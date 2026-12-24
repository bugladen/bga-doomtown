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
 * Pistol Whip (_24228) — choose your unbooted dude in this posse and an opposing dude in the other posse.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24228;

class State_shootout24228 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::SHOOTOUT_24228,
            type: StateType::ACTIVE_PLAYER,
            name: 'shootout24228',
            description: clienttranslate('${actplayer} is resolving Pistol Whip'),
            descriptionMyTurn: clienttranslate('Pistol Whip') . clienttranslate(': ${you} must choose your unbooted dude and an opposing dude'),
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
                'ownDudeIds' => [],
                'opposingDudeIds' => [],
                'cardId' => 0,
                'shootout' => $this->game->getShootoutClientState(),
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::SHOOTOUT_24228,
            'shootout24228'
        );
    }

    #[PossibleAction]
    public function actConfirm24228(int $own_dude_id, int $target_dude_id): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveConfirm($this->game, $own_dude_id, $target_dude_id);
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
        $ownIds = $action->getOwnEligibleDudeIds($this->game, $playerId);
        $opposingIds = $action->getOpposingTargetDudeIds($this->game, $playerId);
        if (empty($ownIds) || empty($opposingIds)) {
            $this->game->gamestate->nextState('back');
            return;
        }
        $action->resolveConfirm($this->game, $ownIds[0], $opposingIds[0]);
    }

    private function findAction(): ?Action_24228
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $chosenId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');

        if ($chosenId !== '') {
            foreach ($this->game->getHandCardsWithActionsForPlayer($playerId) as $card) {
                foreach ($card->getActions() as $action) {
                    if ($action instanceof Action_24228 && $action->Id === $chosenId) {
                        return $action;
                    }
                }
            }
        }

        foreach ($this->game->getAvailableShootoutActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24228) {
                return $entry['action'];
            }
        }

        return null;
    }
}
