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
 * Law Dogs Noon Boot — choose which of your Dudes to boot for influence.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\_24009;
use Bga\Games\doomtown\cards\dt2\actions\Action_24009;

class State_highNoon24009Boot extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24009_BOOT,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24009Boot',
            description: clienttranslate('${actplayer} must boot Dudes with more influence than the target'),
            descriptionMyTurn: clienttranslate('Law Dogs') . clienttranslate(': ${you} must boot Dudes with more influence than the target'),
            transitions: [
                // WHY: Back re-picks the bounty target (does not dump to Actin list).
                'back' => States::HIGH_NOON_24009,
                'next' => States::HIGH_NOON,
                'done' => States::HIGH_NOON_END,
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
                'targetDudeId' => 0,
                'targetInfluence' => 0,
                'booterIds' => [],
                'booterInfluence' => [],
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::HIGH_NOON_24009_BOOT,
            'highNoon24009Boot'
        );
    }

    /**
     * @param string $dude_ids Comma-separated Dude instance ids
     */
    #[PossibleAction]
    public function actConfirmLawDogsBoot(string $dude_ids = ''): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $ids = [];
        foreach (explode(',', $dude_ids) as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            $ids[] = (int) $part;
        }

        $action->resolveBootDudes($this->game, $ids);
    }

    #[PossibleAction]
    public function actBack(): void
    {
        $action = $this->findAction();
        $action?->clearTargetDude($this->game);
        // WHY: Do not call Game::actBack — that clears CHOSEN_ACTION and is meant
        // for leaving the Actin flow entirely. Re-pick target while staying in Actin'.
        $this->game->gamestate->nextState('back');
    }

    public function zombie(int $playerId): void
    {
        $action = $this->findAction();
        if ($action === null) {
            $this->game->gamestate->nextState('back');
            return;
        }

        $owner = $action->getOwningCard($this->game);
        $targetInfluence = 0;
        if ($owner instanceof _24009 && $owner->TargetDudeId > 0) {
            $target = $this->game->getCardObjectFromDb($owner->TargetDudeId);
            if ($target instanceof \Bga\Games\doomtown\cards\Dude) {
                $targetInfluence = (int) $target->ModifiedInfluence;
            }
        }

        $ids = $action->pickZombieBooters($this->game, $playerId, $targetInfluence);
        if ($ids === []) {
            $action->clearTargetDude($this->game);
            $this->game->gamestate->nextState('back');
            return;
        }

        $action->resolveBootDudes($this->game, $ids);
    }

    private function findAction(): ?Action_24009
    {
        $playerId = (int) $this->game->getActivePlayerId();
        foreach ($this->game->getAvailableNoonActionsForPlayer($playerId) as $entry) {
            if ($entry['action'] instanceof Action_24009) {
                return $entry['action'];
            }
        }

        foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if ($action instanceof Action_24009) {
                    return $action;
                }
            }
        }

        return null;
    }
}
