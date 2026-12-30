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
use Bga\Games\doomtown\cards\Card;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;

trait DebugTrait
{
    /**
     * Set the current Dealer to the given player and notify clients to move the Dealer chip.
     */
    #[Debug]
    public function debug_SetDealer(int $playerId): void
    {
        $players = $this->loadPlayersBasicInfos();
        if ($playerId <= 0 || !isset($players[$playerId])) {
            throw new UserException(clienttranslate('Invalid player'));
        }

        // WHY: Only update the DEALER global + notify UI; do not change active player
        // mid-state (same rule as other Studio debug helpers).
        $this->globals->set(Game::DEALER, $playerId);

        $this->notifyAllPlayers(
            'dealer',
            clienttranslate('DEBUG: ${player_name} is now the ${role}'),
            [
                'i18n' => ['role'],
                'player_id' => $playerId,
                'player_name' => $players[$playerId]['player_name'],
                'role' => clienttranslate('Dealer'),
            ]
        );
    }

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
                'card' => $card->getHandPropertyArray($this, $playerId),
            ]
        );
    }

    /**
     * Discard the first `$count` cards from a player's play hand (Hand-{id}).
     *
     * "First" follows the play-hand HandStock order (non-deeds, then deeds, then
     * by id) so Studio matches the leftmost cards on screen. Count larger than
     * the hand discards the remainder. GamblingHand is left alone.
     */
    #[Debug]
    public function debug_DiscardFromPlayHand(int $count, int $playerId): void
    {
        $players = $this->loadPlayersBasicInfos();
        if ($playerId <= 0 || !isset($players[$playerId])) {
            throw new UserException(clienttranslate('Invalid player'));
        }
        if ($count <= 0) {
            throw new UserException(clienttranslate('Count must be positive'));
        }

        $handLocation = $this->getPlayerHandName($playerId);
        $handCards = [];
        foreach ($this->cards->getCardsInLocation($handLocation) as $row) {
            $cardId = (int) ($row['id'] ?? $row['card_id'] ?? 0);
            if ($cardId <= 0) {
                continue;
            }
            $handCards[] = $this->getCardObjectFromDb($cardId);
        }
        if ($handCards === []) {
            throw new UserException(clienttranslate('Play hand is empty'));
        }

        // WHY visual sort: Hand-{id} location_arg is the player id, not a pile index.
        // HandStock shows non-deeds before deeds, then by id — "first" means leftmost.
        usort($handCards, static function (Card $a, Card $b): int {
            $weightA = $a->TypeCode === 'deed' ? 2 : 1;
            $weightB = $b->TypeCode === 'deed' ? 2 : 1;
            if ($weightA !== $weightB) {
                return $weightA <=> $weightB;
            }
            return $a->Id <=> $b->Id;
        });

        $toDiscard = array_slice($handCards, 0, min($count, count($handCards)));
        $discardLocation = $this->getPlayerDiscardName($playerId);
        $playerName = $players[$playerId]['player_name'];

        foreach ($toDiscard as $card) {
            $this->moveCard($card->Id, $discardLocation, $playerId, $card);
            $this->notifyAllPlayers(
                'cardDiscardedFromHand',
                clienttranslate('DEBUG: ${player_name} discards ${card_inject_code}'),
                [
                    'player_id' => $playerId,
                    'player_name' => $playerName,
                    'card_id' => $card->Id,
                    'card_inject_code' => $card->getInjectCode(),
                    'card' => $card->getPropertyArray($this),
                    'discard' => $this->getCardPropertiesInPlayerDiscard($playerId),
                ]
            );
        }
    }

    /**
     * Create a card by printed code (e.g. 24070) and add it to a player's shootout hand
     * (GamblingHand-{id}), refreshing the private gambling hand row.
     */
    #[Debug]
    public function debug_AddCardToShootoutHand(string $cardCode, int $playerId): void
    {
        $players = $this->loadPlayersBasicInfos();
        if ($playerId <= 0 || !isset($players[$playerId])) {
            throw new UserException(clienttranslate('Invalid player'));
        }

        $className = $this->getCardClassName($cardCode);
        if (!class_exists($className)) {
            throw new UserException(clienttranslate('Card not found'));
        }

        $handLocation = $this->getPlayerGamblingHandName($playerId);
        $card = $this->createCardInLocation($cardCode, $handLocation, $playerId, $playerId);

        $handProps = [];
        foreach ($this->cards->getCardsInLocation($handLocation) as $row) {
            $handCard = $this->getCardObjectFromDb((int) $row['id']);
            if ($handCard !== null) {
                $handProps[] = $handCard->getPropertyArray($this);
            }
        }

        $this->notifyPlayer(
            $playerId,
            'gamblingHand',
            clienttranslate('DEBUG: ${card_inject_code} added to shootout hand'),
            [
                'card_inject_code' => $card->getInjectCode(),
                'card' => $card->getPropertyArray($this),
                'hand' => $handProps,
                'label' => clienttranslate('Shootout'),
                'count' => count($handProps),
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
     * Create a card by printed code and put it on top of a player's discard pile.
     */
    #[Debug]
    public function debug_AddCardToTopOfDiscard(string $cardCode, int $playerId): void
    {
        $players = $this->loadPlayersBasicInfos();
        if ($playerId <= 0 || !isset($players[$playerId])) {
            throw new UserException(clienttranslate('Invalid player'));
        }

        $className = $this->getCardClassName($cardCode);
        if (!class_exists($className)) {
            throw new UserException(clienttranslate('Card not found'));
        }

        $discard = $this->getPlayerDiscardName($playerId);
        $card = $this->createCardInLocation($cardCode, $discard, $playerId, $playerId);
        // WHY: createCardInLocation seats by raw INSERT; extreme-position makes it
        // the next getCardOnTop / getTopCardInPlayerDiscard.
        $this->cards->insertCardOnExtremePosition($card->Id, $discard, true);

        $this->notifyAllPlayers(
            'cardDiscardedFromDeck',
            clienttranslate('DEBUG: ${card_inject_code} added to top of ${player_name}\'s discard pile'),
            [
                'player_id' => $playerId,
                'player_name' => $players[$playerId]['player_name'],
                'card_id' => $card->Id,
                'card_inject_code' => $card->getInjectCode(),
                'card' => $card->getPropertyArray($this),
                'discard' => $this->getCardPropertiesInPlayerDiscard($playerId),
            ]
        );
    }

    /**
     * Create a Dude by printed code (e.g. 24095) and play it at the player's Outfit (Home-{id}).
     * Studio use: seat a Dude directly in play without paying Ghost Rock or advancing the state machine.
     */
    #[Debug]
    public function debug_PlayDude(string $cardCode, int $playerId): void
    {
        $players = $this->loadPlayersBasicInfos();
        if ($playerId <= 0 || !isset($players[$playerId])) {
            throw new UserException(clienttranslate('Invalid player'));
        }

        $className = $this->getCardClassName($cardCode);
        if (!class_exists($className)) {
            throw new UserException(clienttranslate('Card not found'));
        }
        if (!is_subclass_of($className, Dude::class)) {
            throw new UserException(clienttranslate('Card is not a Dude'));
        }

        $home = $this->getPlayerHomeName($playerId);
        $dude = $this->createCardInLocation($cardCode, $home, $playerId, $playerId);
        // WHY: createCardInLocation skips moveCard, so Hustings (_24110) would not fold.
        $this->refreshDudeAttachmentBonuses($dude, $dude->Id);
        $dude = $this->getCardObjectFromDb($dude->Id);
        if (!$dude instanceof Dude) {
            throw new UserException(clienttranslate('Card is not a Dude'));
        }

        $props = $dude->getPropertyArray($this);
        $props['ownerId'] = $playerId;
        $props['controllerId'] = $playerId;

        $influence = $this->getTotalInfluenceForPlayer($playerId);
        $control = $this->getTotalControlForPlayer($playerId);

        // WHY: Reuse recruitDude so clients place the Dude at Home-{id} and refresh
        // control/influence without touching stash (stash is omitted) or the state machine.
        $this->notifyAllPlayers(
            'recruitDude',
            clienttranslate('DEBUG: ${player_name} plays ${dude_inject_code} at home'),
            [
                'player_id' => $playerId,
                'player_name' => $players[$playerId]['player_name'],
                'dude_inject_code' => $dude->getInjectCode(),
                'dude' => $props,
                'influence' => $influence,
                'control' => $control,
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
     * Absolute set via setBountyOnDude (same pattern as debug_SetControl / debug_SetStash).
     * Pass 0 to clear Wanted. Fires EventDudeBountyChanged on every amount change,
     * plus Became-wanted / No-longer-wanted on the Wanted edges.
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

        $this->setBountyOnDude($dude, $amount, 0);
        // WHY skipTransitions: debug runs mid-state; do not advance the game machine.
        $this->world->runEvents(true);

        $controllerId = (int) $dude->ControllerId;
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
     * Routes through setBonusControlOnDude (fires EventCardControlChanged) + refresh so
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
        // WHY always clearTurnControl: Set means effect-granted CP is exactly $amount.
        $this->setBonusControlOnDude($dude, $amount, 0, true);
        // WHY skipTransitions: debug runs mid-state; do not advance the game machine.
        $this->world->runEvents(true);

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
     * Use before / during Lowball or a shootout so Cheatin' Resolutions become
     * available without needing duplicate suit+value from the deck.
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
    public function debug_ClearForcedCheatinHand(int $playerId): void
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

    /**
     * Mark a player's GamblingHand as legal until cleared (Studio only).
     * Use before / during Lowball or a shootout so a naturally cheatin' hand
     * (duplicate suit+value) evaluates as legal for traits and Resolutions.
     */
    #[Debug]
    public function debug_ForceLegalHand(int $playerId): void
    {
        if ($playerId <= 0) {
            throw new UserException(clienttranslate('Invalid player'));
        }

        $this->setForcedLegalHand($playerId, true);

        $this->notifyAllPlayers(
            'message',
            clienttranslate('DEBUG: ${player_name} next GamblingHand forced legal'),
            [
                'player_id' => $playerId,
                'player_name' => $this->getPlayerNameById($playerId),
            ]
        );
    }

    /**
     * Clear Studio force-legal for one player, or all players when $playerId is 0.
     */
    #[Debug]
    public function debug_ClearForcedLegalHand(int $playerId): void
    {
        $this->clearForcedLegalHands($playerId);

        if ($playerId > 0) {
            $this->notifyAllPlayers(
                'message',
                clienttranslate('DEBUG: cleared forced legal for ${player_name}'),
                [
                    'player_id' => $playerId,
                    'player_name' => $this->getPlayerNameById($playerId),
                ]
            );
            return;
        }

        $this->notifyAllPlayers(
            'message',
            clienttranslate('DEBUG: cleared all forced legal hands'),
            []
        );
    }

    /**
     * Unequip a Goods attached to a Dude and discard it to its owner's pile (Studio only).
     *
     * Pass the goods DB card id (same as debug_BootCard). Routes through
     * EventCardDiscardedFromPlay so EventHub resets the card, refreshes the host
     * Dude's Modified* / Stud / influence, and sends cardDiscardedFromPlay.
     */
    #[Debug]
    public function debug_DiscardAttachedGoods(int $cardId): void
    {
        $this->world->buildWorld();
        // WHY getCardById: missing ids return null (DB fallback). buildWorld RAM does
        // not load Dude-{id} attachments, so an equipped goods is found via that fallback.
        $goods = $this->world->getCardById($cardId);
        if (!$goods instanceof Goods) {
            throw new UserException(clienttranslate('Goods not found'));
        }

        $hostDudeId = $this->parseDudeIdFromAttachmentLocation((string) $goods->Location);
        if ($hostDudeId === null) {
            throw new UserException(clienttranslate('Goods is not attached to a Dude'));
        }

        $host = $this->world->getCardById($hostDudeId);
        if (!$host instanceof Dude || !$host->isInPlay()) {
            throw new UserException(clienttranslate('Dude not found'));
        }

        $fromLocation = (string) $goods->Location;
        $ownerId = $goods->OwnerId > 0 ? (int) $goods->OwnerId : (int) $goods->ControllerId;

        // WHY addCardToWorld: EventHub iterates world RAM for handleEvent. Attachments
        // are not loaded by buildWorld, so put the goods + host in RAM (same as Action_24153).
        $this->world->addCardToWorld($goods);
        $this->world->addCardToWorld($host);
        $this->world->queueEvent(EventFactory::createCardDiscardedFromPlayEvent(
            $ownerId,
            $goods->Id,
            $fromLocation
        ));
        // WHY skipTransitions: debug runs mid-state; do not advance the game machine.
        $this->world->runEvents(true);

        if ((int) $this->globals->get(Game::SHOOTOUT_ACTIVE, 0) === 1) {
            // WHY: cardDiscardedFromPlay peels the panel attach clone and host badges;
            // posse bullet / influence totals still come from posseFormed.
            $this->notifyPosseSync();
        }
    }

    /**
     * Grant a keyword to a card currently in play (Studio only).
     *
     * Pass the DB card id (same as debug_BootCard) and the full label
     * ("Deputy", "Huckster 2"). Dudes route through grantKeywordToDude so
     * EventDudeKeywordChanged still fires (Bobo Huckster bonus). Other in-play
     * types persist GrantedKeywords; printed Keywords stay the constructor list.
     */
    #[Debug]
    public function debug_AddKeywordToCard(int $cardId, string $keyword): void
    {
        $keyword = trim($keyword);
        if ($keyword === '') {
            throw new UserException(clienttranslate('Keyword cannot be empty'));
        }

        $this->world->buildWorld();
        $card = $this->world->getCardById($cardId);
        if ($card === null) {
            throw new UserException(clienttranslate('Card not found'));
        }
        if (!$card->isInPlay()) {
            throw new UserException(clienttranslate('Card is not in play'));
        }

        if ($card instanceof Dude) {
            // WHY grantKeywordToDude: printed Keywords stay; rating changes queue
            // EventDudeKeywordChanged so in-play listeners (Bobo) still refresh.
            $this->grantKeywordToDude($card, $keyword, 0);
            // WHY skipTransitions: debug runs mid-state; do not advance the game machine.
            $this->world->runEvents(true);
            $card = $this->getCardObjectFromDb($cardId);
            if ($card === null) {
                throw new UserException(clienttranslate('Card not found'));
            }
        } elseif (!in_array($keyword, $card->GrantedKeywords, true)) {
            // WHY GrantedKeywords: same leave-play reset as Dude grants; no
            // EventDudeKeywordChanged — that event is Dude-keyed.
            $card->GrantedKeywords[] = $keyword;
            $card->IsUpdated = true;
            $this->updateCardObjectInDb($card);
            $this->world->addCardToWorld($card);
        }

        $controllerId = (int) $card->ControllerId;
        $this->notifyAllPlayers(
            'cardKeywordsChanged',
            clienttranslate('DEBUG: ${card_inject_code} gained ${keyword}'),
            [
                'player_id' => $controllerId,
                'player_name' => $this->getPlayerNameById($controllerId),
                'card_id' => $card->Id,
                'card_inject_code' => $card->getInjectCode(),
                'keyword' => $keyword,
                'card' => $card->getPropertyArray($this),
            ]
        );
    }
}
