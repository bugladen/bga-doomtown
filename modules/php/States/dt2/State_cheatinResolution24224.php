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
 * Coachwhip! (_24224) Cheatin' Resolution — choose a dude to boot (Gamblin')
 * or ace (Shootout).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24224;

class State_cheatinResolution24224 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::CHEATIN_RESOLUTION_24224,
            type: StateType::ACTIVE_PLAYER,
            name: 'cheatinResolution24224',
            description: clienttranslate('${actplayer} must choose a dude for Coachwhip!'),
            descriptionMyTurn: clienttranslate('Coachwhip!') . clienttranslate(': ${you} must choose a dude'),
            transitions: [
                'next' => States::SHOOTOUT_RESOLUTION_CHECK,
                'end' => States::SHOOTOUT_END,
                'next_gamblin' => States::GAMBLIN_CHEATIN_RESOLUTION_NEXT,
            ],
            updateGameProgression: false,
            initialPrivate: null,
        );
    }

    public function getArgs(): array
    {
        $ctx = Action_24224::readContext($this->game);
        if ($ctx === null) {
            return [
                'mode' => '',
                'dudeIds' => [],
                'shootout' => null,
            ];
        }

        $isShootout = ($ctx['mode'] === 'shootout');
        $dudeIds = Action_24224::validTargetDudeIdsFor($ctx['cheatinPlayerId'], $isShootout, $this->game);

        return [
            'mode' => $ctx['mode'],
            'dudeIds' => $dudeIds,
            'shootout' => $isShootout ? $this->game->getShootoutClientState() : null,
        ];
    }

    #[PossibleAction]
    public function actSelect24224Dude(int $dudeId): void
    {
        Action_24224::resolveTarget($this->game, $dudeId);
    }

    public function zombie(int $playerId): void
    {
        $ctx = Action_24224::readContext($this->game);
        if ($ctx === null) {
            $this->game->gamestate->nextState('next_gamblin');
            return;
        }

        $isShootout = ($ctx['mode'] === 'shootout');
        $dudeIds = Action_24224::validTargetDudeIdsFor($ctx['cheatinPlayerId'], $isShootout, $this->game);
        if (!empty($dudeIds)) {
            Action_24224::resolveTarget($this->game, $dudeIds[0]);
            return;
        }

        $this->game->globals->set(Game::CHEATIN_RESOLUTION_CONTEXT, '');
        if ($isShootout) {
            $this->game->advanceShootoutResolutionAfterPlay();
        } else {
            $this->game->advanceGamblinCheatinResolutionAfterPlay();
        }
    }
}
