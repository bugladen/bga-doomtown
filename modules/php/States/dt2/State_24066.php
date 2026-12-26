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
 * Philip Swinford (_24066) — optional play-hand discard after an opponent reveals
 * a cheatin' hand.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\_24066;

class State_24066 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::CHEATIN_REVEAL_24066,
            type: StateType::ACTIVE_PLAYER,
            name: 'cheatinReveal24066',
            description: clienttranslate('${actplayer} may discard a card from their play hand to draw a card'),
            descriptionMyTurn: clienttranslate('Philip Swinford') . clienttranslate(': ${you} may discard a card from your play hand to draw a card'),
            transitions: [
                'next' => States::CHEATIN_REVEAL_TRAITS_CHECK,
            ],
            updateGameProgression: false,
            initialPrivate: null,
        );
    }

    public function getArgs(): array
    {
        $offer = $this->game->peekCheatinRevealTraitOffer();
        $playerId = (int) $this->game->getActivePlayerId();
        $dudeId = $offer !== null ? (int) $offer['dudeId'] : 0;

        return [
            'dudeId' => $dudeId,
            'shootout' => $this->game->getShootoutClientState(),
            '_private' => [
                $playerId => [
                    'hand' => $this->game->getCardPropertiesInPlayerHand($playerId),
                ],
            ],
        ];
    }

    #[PossibleAction]
    public function actConfirm24066(int $discardCardId): void
    {
        $philip = $this->findPhilip();
        if ($philip === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $philip->resolveConfirm($this->game, $discardCardId);
    }

    #[PossibleAction]
    public function actDecline24066(): void
    {
        $philip = $this->findPhilip();
        if ($philip === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $philip->resolveDecline($this->game);
    }

    public function zombie(int $playerId): void
    {
        unset($playerId);
        $philip = $this->findPhilip();
        if ($philip === null) {
            $this->game->popCheatinRevealTraitOffer();
            $this->game->gamestate->nextState('next');
            return;
        }
        // WHY: Optional trait — zombie declines rather than discarding a play-hand card.
        $philip->resolveDecline($this->game);
    }

    private function findPhilip(): ?_24066
    {
        $offer = $this->game->peekCheatinRevealTraitOffer();
        if ($offer === null) {
            return null;
        }
        $card = $this->game->getCardObjectFromDb((int) $offer['dudeId']);

        return $card instanceof _24066 ? $card : null;
    }
}
