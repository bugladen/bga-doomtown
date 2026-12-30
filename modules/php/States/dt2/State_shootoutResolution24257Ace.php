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
 * Point Blank (_24257) Resolution — opponent aces a posse dude with lower bullets.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24257;

class State_shootoutResolution24257Ace extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::SHOOTOUT_RESOLUTION_24257_ACE,
            type: StateType::ACTIVE_PLAYER,
            name: 'shootoutResolution24257Ace',
            description: clienttranslate('${actplayer} must ace a dude for Point Blank'),
            descriptionMyTurn: clienttranslate('Point Blank') . clienttranslate(': ${you} must ace a dude in your posse with lower bullets'),
            transitions: [
                'next' => States::SHOOTOUT_RESOLUTION_CHECK,
                'end' => States::SHOOTOUT_END,
            ],
            updateGameProgression: false,
            initialPrivate: null,
        );
    }

    public function getArgs(): array
    {
        $ctx = Action_24257::readContext($this->game);
        if ($ctx === null) {
            return [
                'dudeIds' => [],
                'shootout' => $this->game->getShootoutClientState(),
            ];
        }

        return [
            'dudeIds' => Action_24257::aceTargetDudeIdsFor($this->game, $ctx),
            'shootout' => $this->game->getShootoutClientState(),
        ];
    }

    #[PossibleAction]
    public function actSelect24257Ace(int $dude_id): void
    {
        Action_24257::resolveAce($this->game, $dude_id);
    }

    public function zombie(int $playerId): void
    {
        $ctx = Action_24257::readContext($this->game);
        if ($ctx === null) {
            $this->game->gamestate->nextState('next');
            return;
        }

        $dudeIds = Action_24257::aceTargetDudeIdsFor($this->game, $ctx);
        if ($dudeIds !== []) {
            Action_24257::resolveAce($this->game, $dudeIds[0]);
            return;
        }

        $this->game->globals->set(Game::POINT_BLANK_CONTEXT, '');
        $this->game->gamestate->changeActivePlayer($ctx['casterId']);
        $this->game->advanceShootoutResolutionAfterPlay();
    }
}
