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
 * Faithful Hound (_24153) — after successful pull, boot opposing goods or
 * discard Faithful Hound to discard the goods instead.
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

class State_shootout24153Choice extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::SHOOTOUT_24153_CHOICE,
            type: StateType::ACTIVE_PLAYER,
            name: 'shootout24153Choice',
            description: clienttranslate('${actplayer} may discard Faithful Hound to discard the opposing goods instead of booting it'),
            descriptionMyTurn: clienttranslate('Faithful Hound') . clienttranslate(': ${you} may discard Faithful Hound to discard the opposing goods instead of booting it'),
            transitions: [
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
                'goodsId' => 0,
                'hostDudeId' => 0,
                'targetGoodsId' => (int) $this->game->globals->get(Game::SHOOTOUT_ABILITY_TARGET_ID, 0),
                'targetValue' => 0,
                'targetBooted' => false,
                'shootout' => $this->game->getShootoutClientState(),
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::SHOOTOUT_24153_CHOICE,
            'shootout24153Choice'
        );
    }

    #[PossibleAction]
    public function act24153Boot(): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveBootTarget($this->game);
    }

    #[PossibleAction]
    public function act24153Discard(): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveDiscardInstead($this->game);
    }

    public function zombie(int $playerId): void
    {
        $action = $this->findAction();
        if ($action === null) {
            $this->game->advanceShootoutPlaysAfterPlay(false);
            return;
        }
        // WHY: Default to booting the opposing goods rather than sacrificing Faithful Hound.
        $action->resolveBootTarget($this->game);
    }

    private function findAction(): ?Action_24153
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $chosenId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');

        if ($chosenId !== '') {
            foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
                foreach ($card->getActions() as $action) {
                    if ($action instanceof Action_24153 && $action->Id === $chosenId) {
                        return $action;
                    }
                }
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
