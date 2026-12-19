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
 * Long Strides Ranch (_24117) step 4 — choose Joker pull value (1–13)
 * after pulling a Joker during Gadget Horse invention.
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

class State_highNoon24117Joker extends GameState
{
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24117_JOKER,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24117Joker',
            description: clienttranslate('${actplayer} must choose a value for the Joker pull'),
            descriptionMyTurn: clienttranslate('${you} must choose the Joker\'s pull value (1–13)'),
            transitions: [
                // WHY: Costs already paid and pull revealed — no Back.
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
            return [
                'pullCardId' => (int) $this->game->globals->get(Game::PULL_CARD_ID, 0),
                'selectedHorseId' => 0,
                'targetDudeId' => 0,
                'inventorDudeId' => 0,
                'difficulty' => 0,
                'deedId' => 0,
            ];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::HIGH_NOON_24117_JOKER,
            'highNoon24117Joker'
        );
    }

    #[PossibleAction]
    public function actChoose24117JokerValue(int $value): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $action->resolveJokerValue($this->game, $value);
    }

    public function zombie(int $playerId): void
    {
        $action = $this->findAction();
        if ($action === null) {
            $this->game->zombiePassHighNoon($playerId);
            return;
        }
        // WHY: Zombie picks max value so skill tests are as likely as possible to succeed.
        $action->resolveJokerValue($this->game, 13);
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
