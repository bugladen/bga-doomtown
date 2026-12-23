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
 * Soul Blast — choose Joker pull value (1–13) after Hex boot + pull.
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

class State_shootout24181Joker extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::SHOOTOUT_24181_JOKER,
            type: StateType::ACTIVE_PLAYER,
            name: 'shootout24181Joker',
            description: clienttranslate('${actplayer} must choose a value for the Joker pull'),
            descriptionMyTurn: clienttranslate('Soul Blast') . clienttranslate(': ${you} must choose the Joker\'s pull value (1–13)'),
            transitions: [
                // WHY: Costs already paid — no Back; only finish into plays or end.
                'next' => States::SHOOTOUT_PLAYS_CHECK,
                'end' => States::SHOOTOUT_END,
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
                'pullCardId' => (int) $this->game->globals->get(Game::PULL_CARD_ID, 0),
                'targetDudeId' => (int) $this->game->globals->get(Game::SHOOTOUT_ABILITY_TARGET_ID, 0),
                'difficulty' => 0,
                'shootout' => $this->game->getShootoutClientState(),
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::SHOOTOUT_24181_JOKER,
            'shootout24181Joker'
        );
    }

    #[PossibleAction]
    public function actChoose24181JokerValue(int $value): void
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
        // WHY: Zombie picks max value so skill tests are as likely as possible to succeed.
        $action->resolveJokerValue($this->game, 13);
    }

    private function findAction(): ?Action_24181
    {
        $playerId = (int) $this->game->getActivePlayerId();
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
