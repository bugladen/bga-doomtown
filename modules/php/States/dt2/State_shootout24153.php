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
 * Faithful Hound (_24153) — choose a goods in the opposing posse.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24153;

class State_shootout24153 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::SHOOTOUT_24153,
            type: StateType::ACTIVE_PLAYER,
            name: 'shootout24153',
            description: clienttranslate('${actplayer} must choose an opposing goods for Faithful Hound'),
            descriptionMyTurn: clienttranslate('Faithful Hound') . clienttranslate(': ${you} must choose an opposing goods'),
            transitions: [
                'back' => States::SHOOTOUT_PLAYS,
                'next' => States::SHOOTOUT_PLAYS_CHECK,
                'end' => States::SHOOTOUT_END,
                'joker' => States::SHOOTOUT_24153_JOKER,
                'choice' => States::SHOOTOUT_24153_CHOICE,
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
                'opposingGoodsIds' => [],
                'goodsId' => 0,
                'hostDudeId' => 0,
                'shootout' => $this->game->getShootoutClientState(),
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::SHOOTOUT_24153,
            'shootout24153'
        );
    }

    #[PossibleAction]
    public function actConfirm24153(int $goods_id): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveConfirmTarget($this->game, $goods_id);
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
        $ids = $action->getOpposingTargetGoodsIds($this->game, $playerId);
        if ($ids === []) {
            $this->game->gamestate->nextState('back');
            return;
        }
        $action->resolveConfirmTarget($this->game, $ids[0]);
    }

    private function findAction(): ?Action_24153
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $chosenId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');

        // WHY: Check CHOSEN_ACTION first so two Faithful Hounds in the same posse
        // resolve the exact copy the player clicked.
        if ($chosenId !== '') {
            foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
                foreach ($card->getActions() as $action) {
                    if ($action instanceof Action_24153 && $action->Id === $chosenId) {
                        return $action;
                    }
                }
            }
        }

        foreach ($this->game->getAvailableShootoutActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24153) {
                return $entry['action'];
            }
        }

        foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if ($action instanceof Action_24153) {
                    return $action;
                }
            }
        }

        return null;
    }
}
