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
use Bga\Games\doomtown\cards\dt2\reacts\React_24086;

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
                'next' => States::SHOOTOUT_PLAYS_CHECK,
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
    public function actConfirm24086(): void
    {
        $react = $this->findReact24086();
        if ($react === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $react->resolveConfirm($this->game);
    }

    #[PossibleAction]
    public function actDecline24086(): void
    {
        $react = $this->findReact24086();
        if ($react === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $react->resolveDecline($this->game);
    }

    public function zombie(int $playerId): void
    {
        $react = $this->findReact24086();
        if ($react === null) {
            $this->game->clearHexCastReactPending();
            $this->game->advanceShootoutPlaysAfterPlay(false);
            return;
        }
        // WHY: Optional React — zombie declines rather than discarding the Hex.
        $react->resolveDecline($this->game);
    }

    private function findReact24086(): ?React_24086
    {
        $dudeId = (int) $this->game->globals->get(Game::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, 0);
        if ($dudeId <= 0) {
            return null;
        }
        $card = $this->game->getCardObjectFromDb($dudeId);
        if (!$card instanceof _24086) {
            return null;
        }
        foreach ($card->getReacts() as $react) {
            if ($react instanceof React_24086) {
                return $react;
            }
        }

        return null;
    }
}
