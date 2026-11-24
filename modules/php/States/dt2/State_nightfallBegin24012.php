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
 * The Sloane Gang Nightfall reward — ghost rock or permanent control point.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\_24012;
use Bga\Games\doomtown\cards\dt2\actions\Action_24012;

class State_nightfallBegin24012 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::NIGHTFALL_BEGIN_24012,
            type: StateType::ACTIVE_PLAYER,
            name: 'nightfallBegin24012',
            description: clienttranslate('${actplayer} must choose a Sloane Gang Nightfall reward'),
            descriptionMyTurn: clienttranslate('The Sloane Gang') . clienttranslate(': ${you} must choose a Nightfall reward'),
            transitions: [
                'events' => States::NIGHTFALL_BEGIN_EVENTS,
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
                'pendingDudeId' => 0,
                'canGainControl' => false,
                'ghostRockAmount' => 0,
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::NIGHTFALL_BEGIN_24012,
            'nightfallBegin24012'
        );
    }

    #[PossibleAction]
    public function actSloaneGangGainGhostRock(): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveGhostRockReward($this->game);
        $this->game->gamestate->nextState('events');
    }

    #[PossibleAction]
    public function actSloaneGangGainControlPoint(): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveControlPointReward($this->game);
        $this->game->gamestate->nextState('events');
    }

    public function zombie(int $playerId): void
    {
        $action = $this->findAction();
        if ($action === null) {
            $this->game->gamestate->nextState('events');
            return;
        }
        // Prefer permanent CP when legal; otherwise GR.
        $args = $action->getArgsFromAction(
            $this->game,
            States::NIGHTFALL_BEGIN_24012,
            'nightfallBegin24012'
        );
        if (!empty($args['canGainControl'])) {
            $action->resolveControlPointReward($this->game);
        } else {
            $action->resolveGhostRockReward($this->game);
        }
        $this->game->gamestate->nextState('events');
    }

    private function findAction(): ?Action_24012
    {
        $playerId = (int) $this->game->getActivePlayerId();
        foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            if (!$card instanceof _24012) {
                continue;
            }
            foreach ($card->getActions() as $action) {
                if ($action instanceof Action_24012) {
                    return $action;
                }
            }
        }

        return null;
    }
}
