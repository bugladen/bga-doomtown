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
 * Long Strides Ranch (_24117) step 3 (Gadget Horse only) — choose an unbooted
 * Mad Scientist (at any location — DT2e p. 29 Inventing via Card Effect)
 * to boot and make the skill pull.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24117;

class State_highNoon24117Inventor extends GameState
{
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24117_INVENTOR,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24117Inventor',
            description: clienttranslate('${actplayer} must choose a Mad Scientist to invent the Gadget Horse'),
            descriptionMyTurn: clienttranslate('${you} must choose an unbooted Mad Scientist to invent the Gadget Horse'),
            transitions: [
                'joker' => States::HIGH_NOON_24117_JOKER,
                'back' => States::HIGH_NOON_24117_DUDE,
                'next' => States::HIGH_NOON,
                'done' => States::HIGH_NOON_END,
            ],
            updateGameProgression: false,
            initialPrivate: null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgs(): array
    {
        $action = $this->findAction();
        if ($action === null) {
            return ['actinDudeIds' => [], 'selectedHorseId' => 0, 'targetDudeId' => 0, 'deedId' => 0];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::HIGH_NOON_24117_INVENTOR,
            'highNoon24117Inventor'
        );
    }

    #[PossibleAction]
    public function actSelectInventor24117(int $dude_id): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $action->resolveSelectInventor($this->game, $dude_id);
    }

    #[PossibleAction]
    public function actBack(): void
    {
        $action = $this->findAction();
        if ($action !== null) {
            $action->clearTargetDude($this->game);
        }
        $this->game->gamestate->nextState('back');
    }

    public function zombie(int $playerId): void
    {
        $action = $this->findAction();
        if ($action !== null) {
            $action->clearSelectedHorse($this->game);
        }
        $this->game->zombiePassHighNoon($playerId);
    }

    private function findAction(): ?Action_24117
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $chosenId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');
        $fallback = null;
        foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if ($action instanceof Action_24117) {
                    if ($chosenId !== '' && $action->Id === $chosenId) {
                        return $action;
                    }
                    $fallback ??= $action;
                }
            }
        }

        return $fallback;
    }
}
