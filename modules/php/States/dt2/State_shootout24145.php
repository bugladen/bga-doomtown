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
 * La Quema (_24145) — join posse & optionally choose an opposing dude to boot.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24145;

class State_shootout24145 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::SHOOTOUT_24145,
            type: StateType::ACTIVE_PLAYER,
            name: 'shootout24145',
            description: clienttranslate('${actplayer} is resolving La Quema'),
            descriptionMyTurn: clienttranslate('La Quema') . clienttranslate(': ${you} may choose an opposing dude to boot'),
            transitions: [
                'back' => States::SHOOTOUT_PLAYS,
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
                'opposingDudeIds' => [],
                'goodsId' => 0,
                'hostDudeId' => 0,
                'hostAlreadyInPosse' => false,
                'canSkipBoot' => false,
                'shootout' => $this->game->getShootoutClientState(),
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::SHOOTOUT_24145,
            'shootout24145'
        );
    }

    #[PossibleAction]
    public function actConfirm24145(int $dude_id = 0): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveConfirm($this->game, $dude_id);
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
        $ids = $action->getOpposingTargetDudeIds($this->game, $playerId);
        $action->resolveConfirm($this->game, $ids[0] ?? 0);
    }

    private function findAction(): ?Action_24145
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $chosenId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');

        // WHY: Check CHOSEN_ACTION first so two copies of La Quema resolve the exact copy clicked.
        if ($chosenId !== '') {
            foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
                foreach ($card->getActions() as $action) {
                    if ($action instanceof Action_24145 && $action->Id === $chosenId) {
                        return $action;
                    }
                }
            }
        }

        foreach ($this->game->getAvailableShootoutActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24145) {
                return $entry['action'];
            }
        }

        foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if ($action instanceof Action_24145) {
                    return $action;
                }
            }
        }

        return null;
    }
}
