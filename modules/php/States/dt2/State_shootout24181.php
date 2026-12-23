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
 * Soul Blast — choose opposing Dude target for Shootout Hex X.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24181;

class State_shootout24181 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::SHOOTOUT_24181,
            type: StateType::ACTIVE_PLAYER,
            name: 'shootout24181',
            description: clienttranslate('${actplayer} must choose an opposing Dude for Soul Blast'),
            descriptionMyTurn: clienttranslate('Soul Blast') . clienttranslate(': ${you} must choose an opposing Dude'),
            transitions: [
                'back' => States::SHOOTOUT_PLAYS,
                'next' => States::SHOOTOUT_PLAYS_CHECK,
                'end' => States::SHOOTOUT_END,
                'joker' => States::SHOOTOUT_24181_JOKER,
                // WHY: Dave (_24086) optional React after Hex cast resolves.
                '24086' => States::SHOOTOUT_24086,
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
                'opposingDudeIds' => [],
                'spellId' => 0,
                'hostDudeId' => 0,
                'shootout' => $this->game->getShootoutClientState(),
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::SHOOTOUT_24181,
            'shootout24181'
        );
    }

    #[PossibleAction]
    public function actConfirm24181(int $dude_id): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveConfirmTarget($this->game, $dude_id);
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
        $ids = $action->getOpposingTargetIds($this->game, $playerId);
        if ($ids === []) {
            $this->game->gamestate->nextState('back');
            return;
        }
        $action->resolveConfirmTarget($this->game, $ids[0]);
    }

    private function findAction(): ?Action_24181
    {
        $playerId = (int) $this->game->getActivePlayerId();
        foreach ($this->game->getAvailableShootoutActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24181) {
                return $entry['action'];
            }
        }

        foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if ($action instanceof Action_24181) {
                    return $action;
                }
            }
        }

        return null;
    }
}
