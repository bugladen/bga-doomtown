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
 * Faithful Hound (_24153) — choose Joker pull value (1–13) after boot + pull.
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

class State_shootout24153Joker extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::SHOOTOUT_24153_JOKER,
            type: StateType::ACTIVE_PLAYER,
            name: 'shootout24153Joker',
            description: clienttranslate('${actplayer} must choose a value for the Joker pull'),
            descriptionMyTurn: clienttranslate('Faithful Hound') . clienttranslate(': ${you} must choose the Joker\'s pull value (1–13)'),
            transitions: [
                // WHY: Boot cost + pull already paid — no Back.
                'next' => States::SHOOTOUT_PLAYS_CHECK,
                'end' => States::SHOOTOUT_END,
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
                'pullCardId' => (int) $this->game->globals->get(Game::PULL_CARD_ID, 0),
                'targetGoodsId' => (int) $this->game->globals->get(Game::SHOOTOUT_ABILITY_TARGET_ID, 0),
                'targetValue' => 0,
                'shootout' => $this->game->getShootoutClientState(),
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::SHOOTOUT_24153_JOKER,
            'shootout24153Joker'
        );
    }

    #[PossibleAction]
    public function actChoose24153JokerValue(int $value): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveJokerValue($this->game, $value);
    }

    public function zombie(int $playerId): void
    {
        $action = $this->findAction();
        if ($action === null) {
            $this->game->advanceShootoutPlaysAfterPlay(false);
            return;
        }
        // WHY: Faithful Hound wants a pull lower than the target goods' value —
        // pick 1 (lowest legal value) to maximize success.
        $action->resolveJokerValue($this->game, 1);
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
