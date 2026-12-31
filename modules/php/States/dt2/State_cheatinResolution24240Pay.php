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
 * This'll Hurt in the Mornin' (_24240) — opponent pays 1 Ghost Rock or aces
 * each discarded card when the caster's hand was legal.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Card;
use Bga\Games\doomtown\cards\dt2\actions\Action_24240;

class State_cheatinResolution24240Pay extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::CHEATIN_RESOLUTION_24240_PAY,
            type: StateType::ACTIVE_PLAYER,
            name: 'cheatinResolution24240Pay',
            description: clienttranslate('${actplayer} must pay 1 Ghost Rock or ace the discarded card'),
            descriptionMyTurn: clienttranslate('This\'ll Hurt in the Mornin\'') . clienttranslate(': ${you} must pay 1 Ghost Rock or ace the discarded card'),
            transitions: [
                'next' => States::SHOOTOUT_RESOLUTION_CHECK,
                'end' => States::SHOOTOUT_END,
                'next_gamblin' => States::GAMBLIN_CHEATIN_RESOLUTION_NEXT,
                'stay' => States::CHEATIN_RESOLUTION_24240_PAY,
            ],
            updateGameProgression: false,
            initialPrivate: null,
        );
    }

    public function getArgs(): array
    {
        $ctx = Action_24240::readContext($this->game);
        if ($ctx === null || $ctx['pendingCardIds'] === []) {
            return [
                'mode' => '',
                'card' => null,
                'canPay' => false,
                'remaining' => 0,
                'shootout' => null,
            ];
        }

        $card = $this->game->getCardObjectFromDb($ctx['pendingCardIds'][0]);
        $isShootout = ($ctx['mode'] === 'shootout');

        return [
            'mode' => $ctx['mode'],
            'card' => $card instanceof Card ? $card->getPropertyArray($this->game) : null,
            'canPay' => $this->game->getPlayerStash($ctx['cheatinPlayerId']) >= 1,
            'remaining' => count($ctx['pendingCardIds']),
            'shootout' => $isShootout ? $this->game->getShootoutClientState() : null,
        ];
    }

    #[PossibleAction]
    public function actPay24240(): void
    {
        Action_24240::resolvePay($this->game);
    }

    #[PossibleAction]
    public function actAce24240(): void
    {
        Action_24240::resolveAce($this->game);
    }

    public function zombie(int $playerId): void
    {
        $ctx = Action_24240::readContext($this->game);
        if ($ctx === null || $ctx['pendingCardIds'] === []) {
            $this->game->globals->set(Game::CHEATIN_RESOLUTION_CONTEXT, '');
            $this->game->gamestate->nextState(
                ($ctx['mode'] ?? '') === 'shootout' ? 'next' : 'next_gamblin'
            );
            return;
        }

        if ($this->game->getPlayerStash($playerId) >= 1) {
            Action_24240::resolvePay($this->game);
            return;
        }
        Action_24240::resolveAce($this->game);
    }
}
