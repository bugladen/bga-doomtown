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
use Bga\Games\doomtown\cards\Dude;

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
     * Create a card by printed code (e.g. 24070) and put it in a player's play hand.
     */
    #[Debug]
    public function debug_AddCardToHand(string $cardCode, int $playerId): void
    {
        $className = $this->getCardClassName($cardCode);
        if (!class_exists($className)) {
            throw new UserException(clienttranslate('Card not found'));
        }

        $hand = $this->getPlayerHandName($playerId);
        $card = $this->createCardInLocation($cardCode, $hand, $playerId, $playerId);

        $this->notifyPlayer(
            $playerId,
            'drawCard',
            clienttranslate('DEBUG: ${card_inject_code} added to hand'),
            [
                'card_inject_code' => $card->getInjectCode(),
                'card' => $card->getPropertyArray($this),
            ]
        );
    }

    /**
     * Create a card by printed code and put it on top of a player's draw pile.
     * Studio use: seed the next pull / draw / Lowball card without reshuffling.
     */
    #[Debug]
    public function debug_AddCardToTopOfDeck(string $cardCode, int $playerId): void
    {
        $className = $this->getCardClassName($cardCode);
        if (!class_exists($className)) {
            throw new UserException(clienttranslate('Card not found'));
        }

        $deck = $this->getPlayerDeckName($playerId);
        $card = $this->createCardInLocation($cardCode, $deck, $playerId, $playerId);
        // WHY: createCardInLocation seats by raw INSERT; extreme-position makes it
        // the next getCardOnTop (same pattern as 7s5s debug_AddCardToTopOfFactionDeck).
        $this->cards->insertCardOnExtremePosition($card->Id, $deck, true);
        $this->notifyPlayerDeckCount($playerId);

        $this->notifyAllPlayers(
            'message',
            clienttranslate('DEBUG: ${card_inject_code} added to top of ${player_name}\'s draw pile'),
            [
                'player_id' => $playerId,
                'player_name' => $this->getPlayerNameById($playerId),
                'card_inject_code' => $card->getInjectCode(),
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

    /**
     * Make a Dude in play Wanted by putting bounty on it (Studio only).
     *
     * Goes through addBountyToDude — the single production path — so the real
     * EventDudeBecameWanted fires (hand-cost sync, "wanted dudes you control" cards,
     * dudeWantedChanged notify). Mutating `Bounty` directly would skip all of that.
     */
    #[Debug]
    public function debug_MakeDudeWanted(int $cardId, int $bounty = 1): void
    {
        if ($bounty <= 0) {
            throw new UserException(clienttranslate('Bounty must be at least 1'));
        }

        $this->world->buildWorld();
        $dude = $this->world->getCardById($cardId);
        if (!$dude instanceof Dude) {
            throw new UserException(clienttranslate('Dude not found'));
        }
        // WHY reject: Became-wanted only fires on the 0 → positive edge. Stacking bounty on
        // an already-wanted Dude would "succeed" silently without kicking off the event the
        // caller is trying to test.
        if ((int) $dude->Bounty > 0) {
            throw new UserException(clienttranslate('Dude is already wanted'));
        }

        $this->addBountyToDude($dude, $bounty, 0);
        // WHY skipTransitions: debug runs mid-state; do not advance the game machine.
        $this->world->runEvents(true);

        $controllerId = (int) $dude->ControllerId;
        $this->notifyAllPlayers(
            'dudeBountyChanged',
            clienttranslate('DEBUG: ${card_inject_code} is now Wanted (bounty: ${bounty})'),
            [
                'player_id' => $controllerId,
                'player_name' => $this->getPlayerNameById($controllerId),
                'card_id' => $dude->Id,
                'card_inject_code' => $dude->getInjectCode(),
                'bounty' => $dude->Bounty,
                'dude' => $dude->getPropertyArray($this),
            ]
        );
    }

    /**
     * Clear a Dude's Wanted status by removing all of its bounty (Studio only).
     *
     * Fires the real EventDudeNoLongerWanted (hand-cost recount, dudeWantedChanged).
     * Mirror of debug_MakeDudeWanted; no production bounty-removal path exists yet, so the
     * persist/sync steps here copy addBountyToDude's.
     */
    #[Debug]
    public function debug_ClearDudeWanted(int $cardId): void
    {
        $this->world->buildWorld();
        $dude = $this->world->getCardById($cardId);
        if (!$dude instanceof Dude) {
            throw new UserException(clienttranslate('Dude not found'));
        }
        // WHY reject: No-longer-wanted only fires on the positive → 0 edge; a no-op clear
        // would silently skip the event the caller is trying to test.
        $lostBounty = (int) $dude->Bounty;
        if ($lostBounty <= 0) {
            throw new UserException(clienttranslate('Dude is not wanted'));
        }

        $dude->Bounty = 0;
        $dude->IsUpdated = true;
        $this->updateCardObjectInDb($dude);
        // WHY buildWorld + addCardToWorld: keeps the World RAM copy the persisted instance
        // (see addBountyToDude / Action_24085 on the rebuild-from-DB wipe trap).
        $this->world->buildWorld();
        $this->world->addCardToWorld($dude);

        $controllerId = (int) $dude->ControllerId;
        $this->world->queueEvent(EventFactory::createDudeNoLongerWantedEvent(
            $dude->Id,
            $controllerId,
            $lostBounty,
            0
        ));
        $this->world->runEvents(true);

        $this->notifyAllPlayers(
            'dudeBountyChanged',
            clienttranslate('DEBUG: ${card_inject_code} is no longer Wanted (bounty: ${bounty})'),
            [
                'player_id' => $controllerId,
                'player_name' => $this->getPlayerNameById($controllerId),
                'card_id' => $dude->Id,
                'card_inject_code' => $dude->getInjectCode(),
                'bounty' => $dude->Bounty,
                'dude' => $dude->getPropertyArray($this),
            ]
        );
    }

    /**
     * Mark a player's GamblingHand as cheatin' until cleared (Studio only).
     * Use before / during a shootout so Baker-style Resolutions become available
     * without needing duplicate suit+value from the deck.
     */
    #[Debug]
    public function debug_ForceCheatinHand(int $playerId): void
    {
        if ($playerId <= 0) {
            throw new UserException(clienttranslate('Invalid player'));
        }

        $this->setForcedCheatinHand($playerId, true);

        $this->notifyAllPlayers(
            'message',
            clienttranslate('DEBUG: ${player_name} next GamblingHand forced cheatin\''),
            [
                'player_id' => $playerId,
                'player_name' => $this->getPlayerNameById($playerId),
            ]
        );
    }

    /**
     * Clear Studio force-cheatin' for one player, or all players when $playerId is 0.
     */
    #[Debug]
    public function debug_ClearForcedCheatinHand(int $playerId = 0): void
    {
        $this->clearForcedCheatinHands($playerId);

        if ($playerId > 0) {
            $this->notifyAllPlayers(
                'message',
                clienttranslate('DEBUG: cleared forced cheatin\' for ${player_name}'),
                [
                    'player_id' => $playerId,
                    'player_name' => $this->getPlayerNameById($playerId),
                ]
            );
            return;
        }

        $this->notifyAllPlayers(
            'message',
            clienttranslate('DEBUG: cleared all forced cheatin\' hands'),
            []
        );
    }
}
