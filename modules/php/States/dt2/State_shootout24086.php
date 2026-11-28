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
 * Dave "Slim" Gorman — React after casting a Shootout Hex (confirm / decline).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\_24086;

class State_shootout24086 extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::SHOOTOUT_24086,
            type: StateType::ACTIVE_PLAYER,
            name: 'shootout24086',
            description: clienttranslate('${actplayer} may discard the Hex so all shootout dudes become a draw this round'),
            descriptionMyTurn: clienttranslate('Dave "Slim" Gorman') . clienttranslate(': ${you} may discard the Hex so all shootout dudes become a draw this round'),
            transitions: [
                'next' => States::SHOOTOUT_PLAYS,
                'end' => States::SHOOTOUT_END,
            ],
            updateGameProgression: false,
            initialPrivate: null,
        );
    }

    public function getArgs(): array
    {
        $dudeId = (int) $this->game->globals->get(Game::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, 0);
        $hexId = (int) $this->game->globals->get(Game::SHOOTOUT_HEX_CAST_REACT_HEX_ID, 0);

        return [
            'dudeId' => $dudeId,
            'hexId' => $hexId,
            'shootout' => $this->game->getShootoutClientState(),
        ];
    }

    #[PossibleAction]
    public function actConfirmDaveGormanReact(): void
    {
        $dave = $this->findDave();
        if ($dave === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $dave->resolveReactConfirm($this->game);
    }

    #[PossibleAction]
    public function actDeclineDaveGormanReact(): void
    {
        $dave = $this->findDave();
        if ($dave === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $dave->resolveReactDecline($this->game);
    }

    public function zombie(int $playerId): void
    {
        $dave = $this->findDave();
        if ($dave === null) {
            $this->game->clearHexCastReactPending();
            $this->game->advanceShootoutPlaysAfterPlay(false);
            return;
        }
        // WHY: Optional React — zombie declines rather than discarding the Hex.
        $dave->resolveReactDecline($this->game);
    }

    private function findDave(): ?_24086
    {
        $dudeId = (int) $this->game->globals->get(Game::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, 0);
        if ($dudeId <= 0) {
            return null;
        }
        $card = $this->game->getCardObjectFromDb($dudeId);

        return $card instanceof _24086 ? $card : null;
    }
}
