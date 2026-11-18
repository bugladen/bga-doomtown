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
 * DebugTrait.php
 *
 * Studio debug-console helpers (table tools / cheat actions).
 *
 */
declare(strict_types=1);

namespace Bga\Games\doomtown;

use Bga\GameFramework\Actions\Debug;
use Bga\GameFramework\UserException;

trait DebugTrait
{
    /**
     * Set a player's Stash (Ghost Rock) to an exact value.
     */
    #[Debug]
    public function debug_SetStash(int $stash, int $playerId): void
    {
        $this->DbQuery(
            "UPDATE player SET player_stash = {$stash} WHERE player_id = {$playerId}"
        );

        $this->notifyAllPlayers(
            'stash',
            clienttranslate('DEBUG: ${player_name} Stash now at ${stash}'),
            [
                'player_id' => $playerId,
                'player_name' => $this->getPlayerNameById($playerId),
                'stash' => $stash,
            ]
        );
    }

    /**
     * Boot a card in play (same mechanism as 7s5s engage).
     */
    #[Debug]
    public function debug_BootCard(int $cardId, int $playerId): void
    {
        $this->world->buildWorld();
        $card = $this->world->getCardById($cardId);
        if ($card === null) {
            throw new UserException(clienttranslate('Card not found'));
        }

        $this->world->queueEvent(EventFactory::createCardBootedEvent($playerId, $cardId));
        $this->world->runEvents(true);
    }

    /**
     * Unboot a card in play (same mechanism as 7s5s en garde).
     */
    #[Debug]
    public function debug_UnbootCard(int $cardId, int $playerId): void
    {
        $this->world->buildWorld();
        $card = $this->world->getCardById($cardId);
        if ($card === null) {
            throw new UserException(clienttranslate('Card not found'));
        }

        $this->world->queueEvent(EventFactory::createCardUnbootedEvent($playerId, $cardId));
        $this->world->runEvents(true);
    }
}
