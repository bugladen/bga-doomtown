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
 * Sun in Yer Eyes (_24221) — choose a dude in the shootout, then an effect.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24221;

class State_shootout24221 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::SHOOTOUT_24221,
            type: StateType::ACTIVE_PLAYER,
            name: 'shootout24221',
            description: clienttranslate('${actplayer} is resolving Sun in Yer Eyes'),
            descriptionMyTurn: clienttranslate('Sun in Yer Eyes') . clienttranslate(': ${you} must choose a dude in the shootout and an effect'),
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
                'targetDudeIds' => [],
                'modesByDudeId' => [],
                'cardId' => 0,
                'shootout' => $this->game->getShootoutClientState(),
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::SHOOTOUT_24221,
            'shootout24221'
        );
    }

    #[PossibleAction]
    public function actConfirm24221(int $dude_id, string $mode): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->resolveConfirm($this->game, $dude_id, $mode);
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
        $ids = $action->getTargetDudeIds($this->game, $playerId);
        if (empty($ids)) {
            $this->game->gamestate->nextState('back');
            return;
        }
        $dude = $this->game->getCardObjectFromDb($ids[0]);
        if (!$dude instanceof \Bga\Games\doomtown\cards\Dude) {
            $this->game->gamestate->nextState('back');
            return;
        }
        $modes = $action->getLegalModesForDude($this->game, $playerId, $dude);
        if ($modes === []) {
            $this->game->gamestate->nextState('back');
            return;
        }
        $action->resolveConfirm($this->game, $ids[0], $modes[0]);
    }

    private function findAction(): ?Action_24221
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $chosenId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');

        if ($chosenId !== '') {
            foreach ($this->game->getHandCardsWithActionsForPlayer($playerId) as $card) {
                foreach ($card->getActions() as $action) {
                    if ($action instanceof Action_24221 && $action->Id === $chosenId) {
                        return $action;
                    }
                }
            }
        }

        foreach ($this->game->getAvailableShootoutActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24221) {
                return $entry['action'];
            }
        }

        return null;
    }
}
