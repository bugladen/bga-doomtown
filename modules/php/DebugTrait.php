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
     * Set a Dude's bounty to an exact value (Studio only).
     *
     * Absolute set (not +=) so Studio can dial bounty up or down without Clear + Add —
     * same pattern as debug_SetControl / debug_SetStash. Pass 0 to clear Wanted.
     * Fires EventDudeBecameWanted on 0 → positive and EventDudeNoLongerWanted on
     * positive → 0 (hand-cost sync, dudeWantedChanged). Amount-only changes while
     * already Wanted do not re-fire those edges but still refresh attachment bonuses
     * (Miranda _24082 bounty-threshold bullets).
     */
    #[Debug]
    public function debug_SetBounty(int $cardId, int $amount): void
    {
        if ($amount < 0) {
            throw new UserException(clienttranslate('Bounty cannot be negative'));
        }

        $this->world->buildWorld();
        $dude = $this->world->getCardById($cardId);
        if (!$dude instanceof Dude) {
            throw new UserException(clienttranslate('Dude not found'));
        }

        $previous = (int) $dude->Bounty;
        // WHY absolute: Set means bounty is exactly $amount (dial up/down without two verbs).
        $dude->Bounty = $amount;
        $dude->IsUpdated = true;
        // WHY refresh: continuous "While bounty ≥ N" (Miranda _24082) — Wanted events
        // only fire 0↔positive edges.
        $this->refreshDudeAttachmentBonuses($dude);
        // WHY: keep World RAM on the refreshed instance (rebuild-from-DB wipe trap).
        $this->world->addCardToWorld($dude);

        $controllerId = (int) $dude->ControllerId;
        if ($previous <= 0 && $amount > 0) {
            $this->world->queueEvent(EventFactory::createDudeBecameWantedEvent(
                $dude->Id,
                $controllerId,
                $amount,
                0
            ));
        } elseif ($previous > 0 && $amount === 0) {
            $this->world->queueEvent(EventFactory::createDudeNoLongerWantedEvent(
                $dude->Id,
                $controllerId,
                $previous,
                0
            ));
        }
        // WHY skipTransitions: debug runs mid-state; do not advance the game machine.
        $this->world->runEvents(true);

        $this->notifyAllPlayers(
            'dudeBountyChanged',
            clienttranslate('DEBUG: ${card_inject_code} bounty set to ${amount}'),
            [
                'player_id' => $controllerId,
                'player_name' => $this->getPlayerNameById($controllerId),
                'card_id' => $dude->Id,
                'card_inject_code' => $dude->getInjectCode(),
                'amount' => $amount,
                'bounty' => $dude->Bounty,
                'dude' => $dude->getPropertyArray($this),
            ]
        );
    }

    /**
     * Set a Dude's permanent (BonusControl) control points to an exact value (Studio only).
     *
     * Same path as Allie / Sloane Gang CP rewards: BonusControl + refresh so
     * ModifiedControl / continuous "While has a control point" influence (Miranda
     * _24082) stay correct, then dudeControlChanged for the CP badge + panel totals.
     * Printed Control is never mutated. Pass 0 to clear effect-granted control
     * (BonusControl + TurnControl).
     */
    #[Debug]
    public function debug_SetControl(int $cardId, int $amount): void
    {
        if ($amount < 0) {
            throw new UserException(clienttranslate('Control cannot be negative'));
        }

        $this->world->buildWorld();
        $dude = $this->world->getCardById($cardId);
        if (!$dude instanceof Dude) {
            throw new UserException(clienttranslate('Dude not found'));
        }

        // WHY: Permanent CP lives on BonusControl — printed Control must survive
        // attachment rebuild (same as Action_24078 / Action_24012). Absolute set
        // (not +=) so Studio can dial CP up or down without Clear + Add.
        $dude->BonusControl = $amount;
        // WHY always drop TurnControl: Set means effect-granted CP is exactly
        // $amount; leaving temporary CP would make ModifiedControl lie about the set.
        $dude->clearTurnControl();
        $this->refreshDudeAttachmentBonuses($dude);
        // WHY: keep World RAM on the refreshed instance (rebuild-from-DB wipe trap).
        $this->world->addCardToWorld($dude);

        $controllerId = (int) $dude->ControllerId;
        $this->notifyAllPlayers(
            'dudeControlChanged',
            clienttranslate('DEBUG: ${card_inject_code} BonusControl set to ${amount} (control: ${modified_control})'),
            [
                'player_id' => $controllerId,
                'player_name' => $this->getPlayerNameById($controllerId),
                'card_id' => $dude->Id,
                'card_inject_code' => $dude->getInjectCode(),
                'dude_inject_code' => $dude->getInjectCode(),
                'amount' => $amount,
                'modified_control' => $dude->ModifiedControl,
                'dude' => $dude->getPropertyArray($this),
                'control' => $this->getTotalControlForPlayer($controllerId),
                // WHY: CP can unlock / drop continuous influence (Miranda _24082).
                'influence' => $this->getTotalInfluenceForPlayer($controllerId),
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
