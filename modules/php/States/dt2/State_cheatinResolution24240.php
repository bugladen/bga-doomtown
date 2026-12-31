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
 * This'll Hurt in the Mornin' (_24240) Cheatin' Resolution — caster discards
 * one or two cards from the opponent's cheatin' hand.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24240;

class State_cheatinResolution24240 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::CHEATIN_RESOLUTION_24240,
            type: StateType::ACTIVE_PLAYER,
            name: 'cheatinResolution24240',
            description: clienttranslate('${actplayer} must discard cards from a cheatin\' hand'),
            descriptionMyTurn: clienttranslate('This\'ll Hurt in the Mornin\'') . clienttranslate(': ${you} must discard one or two cards from the cheatin\' hand'),
            transitions: [
                'next' => States::SHOOTOUT_RESOLUTION_CHECK,
                'end' => States::SHOOTOUT_END,
                'next_gamblin' => States::GAMBLIN_CHEATIN_RESOLUTION_NEXT,
                '24240_pay' => States::CHEATIN_RESOLUTION_24240_PAY,
            ],
            updateGameProgression: false,
            initialPrivate: null,
        );
    }

    public function getArgs(): array
    {
        $ctx = Action_24240::readContext($this->game);
        if ($ctx === null) {
            return [
                'mode' => '',
                'handCards' => [],
                'shootout' => null,
            ];
        }

        $isShootout = ($ctx['mode'] === 'shootout');

        return [
            'mode' => $ctx['mode'],
            'handCards' => Action_24240::cheatinHandCardsFor($ctx['cheatinPlayerId'], $this->game),
            'shootout' => $isShootout ? $this->game->getShootoutClientState() : null,
        ];
    }

    #[PossibleAction]
    public function actConfirm24240(string $card_ids): void
    {
        $ids = array_values(array_filter(array_map('intval', explode(',', $card_ids))));
        Action_24240::resolveDiscard($this->game, $ids);
    }

    public function zombie(int $playerId): void
    {
        $ctx = Action_24240::readContext($this->game);
        if ($ctx === null) {
            $this->game->gamestate->nextState('next_gamblin');
            return;
        }

        $ids = Action_24240::cheatinHandCardIdsFor($ctx['cheatinPlayerId'], $this->game);
        if ($ids !== []) {
            Action_24240::resolveDiscard($this->game, [$ids[0]]);
            return;
        }

        $this->game->globals->set(Game::CHEATIN_RESOLUTION_CONTEXT, '');
        if ($ctx['mode'] === 'shootout') {
            $this->game->advanceShootoutResolutionAfterPlay();
        } else {
            $this->game->advanceGamblinCheatinResolutionAfterPlay();
        }
    }
}
