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
 * Bounty Hunter (_24238) — choose an opposing wanted Dude; a Gunslinger token calls them out.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\IHasActions;
use Bga\Games\doomtown\cards\dt2\actions\Action_24238;

class State_highNoon24238 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24238,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24238',
            description: clienttranslate('${actplayer} must choose a wanted dude'),
            descriptionMyTurn: clienttranslate('Bounty Hunter') . clienttranslate(': ${you} must choose a wanted dude for the Gunslinger to call out'),
            transitions: [
                'next' => States::HIGH_NOON,
                'done' => States::HIGH_NOON_END,
                // WHY: printed "cannot refuse" skips the Noon callout respond window.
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
            return ['actinDudeIds' => []];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::HIGH_NOON_24238,
            'highNoon24238'
        );
    }

    #[PossibleAction]
    public function actSelectActinDude(int $dude_id): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $action->actFromActionWithId(
            $this->game,
            States::HIGH_NOON_24238,
            'highNoon24238',
            $dude_id
        );
    }

    public function zombie(int $playerId): void
    {
        $action = $this->findAction();
        if ($action === null) {
            $this->game->advanceHighNoonAfterPlay();
            return;
        }
        // WHY not isAvailableToPlayer: the hand Action is already discarded on announce.
        $dudes = $action->getEligibleTargets($playerId, $this->game);
        if ($dudes === []) {
            $this->game->advanceHighNoonAfterPlay();
            return;
        }
        $action->actFromActionWithId(
            $this->game,
            States::HIGH_NOON_24238,
            'highNoon24238',
            $dudes[0]->Id
        );
    }

    private function findAction(): ?Action_24238
    {
        $cardId = (int) $this->game->globals->get(Game::JOB_CARD_ID, 0);
        $actionId = (string) $this->game->globals->get(Game::JOB_ACTION_ID, '');
        if ($cardId <= 0 || $actionId === '') {
            return null;
        }
        $card = $this->game->getCardObjectFromDb($cardId);
        if (!$card instanceof IHasActions) {
            return null;
        }
        $action = $card->getActionById($actionId);

        return $action instanceof Action_24238 ? $action : null;
    }
}
