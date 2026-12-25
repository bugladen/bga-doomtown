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
 * Bass Reeves (_24077) Noon — pick a nearby wanted dude, then call out or boot it.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24077;

class State_highNoon24077 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24077,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24077',
            description: clienttranslate('${actplayer} may call out or boot a nearby wanted dude with Bass Reeves'),
            descriptionMyTurn: clienttranslate('Bass Reeves') . clienttranslate(': ${you} must choose a nearby wanted dude, then call out or boot it'),
            transitions: [
                'back' => States::HIGH_NOON_ACTIN_CHOOSE_ACTION,
                'next' => States::HIGH_NOON,
                'done' => States::HIGH_NOON_END,
                // WHY: the callout reuses the Noon callout respond / accept states and stShootoutBegin.
                'callOutRespond' => States::HIGH_NOON_CALL_OUT_RESPOND,
                'callOutAccept' => States::SHOOTOUT_BEGIN,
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
                'sourceId' => 0,
                'actinDudeIds' => [],
                'callOutDudeIds' => [],
                'bootDudeIds' => [],
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::HIGH_NOON_24077,
            'highNoon24077'
        );
    }

    #[PossibleAction]
    public function actConfirm24077(int $dudeId, string $mode): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        if ($mode === Action_24077::MODE_CALL_OUT) {
            $action->resolveCallOut($this->game, $dudeId);
            return;
        }
        if ($mode === Action_24077::MODE_BOOT) {
            $action->resolveBoot($this->game, $dudeId);
            return;
        }

        throw new UserException(clienttranslate('Choose to call out or boot'));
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

        $args = $action->getArgsFromAction($this->game, States::HIGH_NOON_24077, 'highNoon24077');
        $callOutIds = $args['callOutDudeIds'] ?? [];
        $bootIds = $args['bootDudeIds'] ?? [];
        if ($callOutIds !== []) {
            $action->resolveCallOut($this->game, (int) $callOutIds[0]);
            return;
        }
        if ($bootIds !== []) {
            $action->resolveBoot($this->game, (int) $bootIds[0]);
            return;
        }

        $this->game->gamestate->nextState('back');
    }

    private function findAction(): ?Action_24077
    {
        $playerId = (int) $this->game->getActivePlayerId();

        $chosenId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');
        if ($chosenId !== '') {
            foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
                foreach ($card->getActions() as $action) {
                    if ($action instanceof Action_24077 && $action->Id === $chosenId) {
                        return $action;
                    }
                }
            }
        }

        foreach ($this->game->getAvailableNoonActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24077) {
                return $entry['action'];
            }
        }

        foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if ($action instanceof Action_24077) {
                    return $action;
                }
            }
        }

        return null;
    }
}
