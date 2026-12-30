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
 * Ramiro Mendoza (_24093) — pay 1 ghost rock or discard him after joining a posse.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\_24093;

class State_24093 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::JOIN_POSSE_24093,
            type: StateType::ACTIVE_PLAYER,
            name: 'joinPosse24093',
            description: clienttranslate('${actplayer} must pay 1 Ghost Rock or discard Ramiro Mendoza'),
            descriptionMyTurn: clienttranslate('Ramiro Mendoza') . clienttranslate(': ${you} must pay 1 Ghost Rock or discard him'),
            transitions: [
                'resume' => States::JOIN_POSSE_24093_RESUME,
            ],
            updateGameProgression: false,
            initialPrivate: null,
        );
    }

    public function getArgs(): array
    {
        $offer = $this->game->peekJoinPossePay24093();
        $playerId = (int) $this->game->getActivePlayerId();
        $dudeId = $offer !== null ? (int) $offer['dudeId'] : 0;

        return [
            'dudeId' => $dudeId,
            'canPay' => $this->game->getPlayerStash($playerId) >= 1,
            'shootout' => $this->game->getShootoutClientState(),
        ];
    }

    #[PossibleAction]
    public function actPay24093(): void
    {
        $ramiro = $this->findRamiro();
        if ($ramiro === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $ramiro->resolvePay($this->game);
    }

    #[PossibleAction]
    public function actDiscard24093(): void
    {
        $ramiro = $this->findRamiro();
        if ($ramiro === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $ramiro->resolveDiscard($this->game);
    }

    public function zombie(int $playerId): void
    {
        $ramiro = $this->findRamiro();
        if ($ramiro === null) {
            $this->game->clearJoinPossePay24093();
            $this->game->gamestate->nextState('resume');
            return;
        }
        // WHY pay when possible: rulebook AI always pays required Ghost Rock if it can.
        if ($this->game->getPlayerStash($playerId) >= 1) {
            $ramiro->resolvePay($this->game);
            return;
        }
        $ramiro->resolveDiscard($this->game);
    }

    private function findRamiro(): ?_24093
    {
        $offer = $this->game->peekJoinPossePay24093();
        if ($offer === null) {
            return null;
        }
        $card = $this->game->getCardObjectFromDb((int) $offer['dudeId']);

        return $card instanceof _24093 ? $card : null;
    }
}
