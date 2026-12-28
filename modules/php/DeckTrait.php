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
 * DeckTrait.php
 *
 * Materialize decks from player.deck_source and keep Deck + serialized Card in sync.
 *
 */
declare(strict_types=1);

namespace Bga\Games\doomtown;

use Bga\GameFramework\SystemException;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\cards\Card;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Outfit;

trait DeckTrait
{
    public function getPlayerHomeName(int $playerId): string
    {
        return 'Home-' . $playerId;
    }

    public function getPlayerDeckName(int $playerId): string
    {
        return 'Deck-' . $playerId;
    }

    public function getPlayerDiscardName(int $playerId): string
    {
        return 'Discard-' . $playerId;
    }

    /**
     * Return the top card of a player's discard pile, or null if empty.
     */
    public function getTopCardInPlayerDiscard(int $playerId): ?Card
    {
        $discardLocation = $this->getPlayerDiscardName($playerId);
        $cardInfo = $this->cards->getCardOnTop($discardLocation);
        if (!$cardInfo || !isset($cardInfo['id'])) {
            return null;
        }

        return $this->getCardObjectFromDb((int) $cardInfo['id']);
    }

    /** Face-up aced cards (Boot Hill) — public pile, never reshuffled into deck. */
    public function getPlayerBootHillName(int $playerId): string
    {
        return 'BootHill-' . $playerId;
    }

    /**
     * Push the absolute Deck-{id} size to all clients (7s5s factionDeckCount pattern).
     */
    public function notifyPlayerDeckCount(int $playerId): void
    {
        $this->notifyAllPlayers(
            'playerDeckCount',
            '',
            [
                'player_id' => $playerId,
                'deckCount' => (int) $this->cards->countCardsInLocation(
                    $this->getPlayerDeckName($playerId)
                ),
            ]
        );
    }

    /** Private selection / play hand for one player (cards come from their deck). */
    public function getPlayerHandName(int $playerId): string
    {
        return 'Hand-' . $playerId;
    }

    /** Private Gamblin' / shootout draw hand (kept separate from the play hand). */
    public function getPlayerGamblingHandName(int $playerId): string
    {
        return 'GamblingHand-' . $playerId;
    }

    public function getPlayerStreetLeftName(int $playerId): string
    {
        return 'StreetLeft-' . $playerId;
    }

    public function getPlayerStreetRightName(int $playerId): string
    {
        return 'StreetRight-' . $playerId;
    }

    /** Out-of-Town deeds for one player (not adjacent to street locations). */
    public function getPlayerOutOfTownName(int $playerId): string
    {
        return 'OutOfTown-' . $playerId;
    }

    /**
     * Eligible starting-gang cards from this player's chosen draw deck:
     * Dudes that may join a starting gang (own faction or drifter, and
     * canBeInStartingGang), plus Core Deeds. Unique titles are offered once
     * (extra copies stay in the deck); Non-Unique cards keep every copy.
     *
     * @return list<Card>
     */
    public function getStartingChoiceCardsFromDeck(int $playerId): array
    {
        $cards = [];
        $outfitGangCode = $this->getOutfitGangCode($playerId);
        /** @var array<string, true> */
        $seenUniqueTitles = [];
        foreach ($this->cards->getCardsInLocation($this->getPlayerDeckName($playerId)) as $row) {
            $card = $this->getCardObjectFromDb((int) $row['id']);
            if ($card instanceof Dude) {
                if (!$card->canBeInStartingGang()) {
                    continue;
                }
                if (!$this->dudeMatchesOutfitOrDrifter($card, $outfitGangCode)) {
                    continue;
                }
                if ($card->isUnique()) {
                    if (isset($seenUniqueTitles[$card->Title])) {
                        continue;
                    }
                    $seenUniqueTitles[$card->Title] = true;
                }
                $cards[] = $card;
                continue;
            }
            if ($card instanceof Deed && $card->hasKeyword('Core')) {
                if ($card->isUnique()) {
                    if (isset($seenUniqueTitles[$card->Title])) {
                        continue;
                    }
                    $seenUniqueTitles[$card->Title] = true;
                }
                $cards[] = $card;
            }
        }

        return $cards;
    }

    public function getOutfitGangCode(int $playerId): string
    {
        $outfitCardId = (int) $this->getUniqueValueFromDB(
            "SELECT outfit_card_id FROM player WHERE player_id = {$playerId}"
        );
        if ($outfitCardId <= 0) {
            throw new UserException(clienttranslate('Outfit not found'));
        }
        $outfit = $this->getCardObjectFromDb($outfitCardId);
        if (!$outfit instanceof Outfit) {
            throw new UserException(clienttranslate('Outfit not found'));
        }

        return $outfit->GangCode;
    }

    public function dudeMatchesOutfitOrDrifter(Dude $dude, string $outfitGangCode): bool
    {
        if ($dude->GangCode === 'neutral' || $dude->GangLetter === '-') {
            return true;
        }

        return $dude->GangCode === $outfitGangCode;
    }

    /**
     * DT2e Upkeep: payable amount for a Dude you control.
     * Other-faction dudes (not same gang, not drifters) add their ModifiedInfluence.
     */
    public function getPayableUpkeepForDude(Dude $dude, ?int $playerId = null): int
    {
        $playerId = $playerId ?? (int) $dude->ControllerId;
        $amount = $dude->ModifiedUpkeep;
        $outfitGangCode = $this->getOutfitGangCode($playerId);
        if (!$this->dudeMatchesOutfitOrDrifter($dude, $outfitGangCode)) {
            $amount += $dude->ModifiedInfluence;
        }

        return $amount;
    }

    /**
     * Influence added to upkeep when the Dude's faction differs from the Outfit.
     * Zero for same-faction dudes and drifters.
     */
    public function getOtherFactionUpkeepSurcharge(Dude $dude, ?int $playerId = null): int
    {
        $playerId = $playerId ?? (int) $dude->ControllerId;
        $outfitGangCode = $this->getOutfitGangCode($playerId);
        if ($this->dudeMatchesOutfitOrDrifter($dude, $outfitGangCode)) {
            return 0;
        }

        return max(0, $dude->ModifiedInfluence);
    }

    /**
     * Resolve a printed card code (e.g. 24012) to its PHP class.
     */
    public function getCardClassName(string $cardCode): string
    {
        $set = match (substr($cardCode, 0, 2)) {
            '24' => 'dt2',
            default => 'dt2',
        };

        return "\\Bga\\Games\\doomtown\\cards\\{$set}\\_{$cardCode}";
    }

    public function instantiateCard(string $cardCode, ?int $id = null): Card
    {
        $className = $this->getCardClassName($cardCode);
        /** @var Card $card */
        $card = new $className();
        if ($id !== null) {
            $card->Id = $id;
        }

        return $card;
    }

    public function getCardObjectFromDb(int $cardId): Card
    {
        $data = $this->getObjectFromDB("SELECT card_serialized FROM card WHERE card_id = {$cardId}");
        $card = unserialize($data['card_serialized']);
        if (!$card instanceof Card) {
            throw new SystemException("Card {$cardId} could not be unserialized");
        }

        $dirty = false;

        // WHY: Deck location is the seat source of truth. A stale Card->Location
        // (e.g. after a world flush mid-request) would hide Actin' / move targets.
        $row = $this->cards->getCard($cardId);
        if (is_array($row) && isset($row['location']) && (string) $row['location'] !== '') {
            $deckLocation = (string) $row['location'];
            if ($card->Location !== $deckLocation) {
                $card->Location = $deckLocation;
                $dirty = true;
            }
        }

        // WHY: Mid-dev games may have Actions with OwnerId 0 if the outfit was
        // serialized before updateActionOwnerIds ran; repair so availability works.
        if ($card instanceof \Bga\Games\doomtown\cards\IHasActions && $card->Id > 0) {
            foreach ($card->getActions() as $action) {
                if (
                    $action instanceof \Bga\Games\doomtown\cards\actions\CardAction
                    && $action->OwnerId <= 0
                ) {
                    $card->updateActionOwnerIds($card->Id);
                    $dirty = true;
                    break;
                }
            }
        }
        if ($card instanceof \Bga\Games\doomtown\cards\IHasReacts && $card->Id > 0) {
            foreach ($card->getReacts() as $react) {
                if (
                    $react instanceof \Bga\Games\doomtown\cards\reacts\CardReact
                    && $react->OwnerId <= 0
                ) {
                    $card->updateReactOwnerIds($card->Id);
                    $dirty = true;
                    break;
                }
            }
        }

        if ($dirty) {
            $this->updateCardObjectInDb($card);
        }

        return $card;
    }

    public function updateCardObjectInDb(Card $card): void
    {
        $serialized = addslashes(serialize($card));
        $this->DbQuery("UPDATE card SET card_serialized = '{$serialized}' WHERE card_id = {$card->Id}");
    }

    /**
     * Stamp a Condition on a card, persist it, sync World, and notify clients
     * so the generic in-play Condition badge + hover update immediately.
     *
     * @return bool true when the condition was newly added (false if already present)
     */
    public function addCardCondition(Card $card, string $condition): bool
    {
        if ($card->hasCondition($condition)) {
            return false;
        }
        $card->addCondition($condition);
        $this->updateCardObjectInDb($card);
        $this->world->addCardToWorld($card);
        $this->notifyAllPlayers('cardConditionAdded', '', [
            'cardId' => $card->Id,
            'condition' => $condition,
            'conditions' => array_values($card->Conditions),
        ]);
        return true;
    }

    /**
     * Remove a Condition from a card, persist it, sync World, and notify clients
     * so the generic in-play Condition badge + hover update immediately.
     *
     * @return bool true when the condition was removed (false if not present)
     */
    public function removeCardCondition(Card $card, string $condition): bool
    {
        if (!$card->hasCondition($condition)) {
            return false;
        }
        $card->removeCondition($condition);
        $this->updateCardObjectInDb($card);
        $this->world->addCardToWorld($card);
        $this->notifyAllPlayers('cardConditionRemoved', '', [
            'cardId' => $card->Id,
            'condition' => $condition,
            'conditions' => array_values($card->Conditions),
        ]);
        return true;
    }

    public function createCardInLocation(
        string $cardCode,
        string $location,
        int $ownerId,
        int $controllerId
    ): Card {
        $safeCode = addslashes($cardCode);
        $safeLocation = addslashes($location);
        $this->DbQuery(
            "INSERT INTO card (card_type, card_type_arg, card_location, card_location_arg) " .
            "VALUES ('{$safeCode}', {$controllerId}, '{$safeLocation}', {$controllerId})"
        );
        $id = (int) $this->DbGetLastId();

        $card = $this->instantiateCard($cardCode, $id);
        $card->OwnerId = $ownerId;
        $card->ControllerId = $controllerId;
        $card->Location = $location;
        if ($card instanceof \Bga\Games\doomtown\cards\IHasActions) {
            $card->updateActionOwnerIds($id);
        }
        if ($card instanceof \Bga\Games\doomtown\cards\IHasReacts) {
            $card->updateReactOwnerIds($id);
        }
        $this->updateCardObjectInDb($card);

        return $card;
    }

    /**
     * Move deck row and keep Card->Location synchronized.
     */
    public function moveCard(int $cardId, string $location, int $locationArg = 0, ?Card $card = null): Card
    {
        $this->cards->moveCard($cardId, $location, $locationArg);

        if ($card === null) {
            $card = $this->getCardObjectFromDb($cardId);
        }

        // WHY capture before overwrite: Rattler bullets-for-control UI edge needs from→to.
        $previousLocation = (string) $card->Location;
        // WHY: Bobo (_24045) reads every in-play Dude, so an in-play edge can move other dudes'
        // bullets. Captured before Location changes; compared again after the move.
        $wasInPlay = $card->isInPlay();

        $card->Location = $location;
        if ($this->isDiscardOrBootHillLocation($location)) {
            $this->clearUsedAbilities($card);
        }
        // WHY: "until he leaves that deed" (Lawrence _24081) — every dude move, discard and
        // ace funnels through here, so this is the one place that cannot miss a departure.
        // Mutate the live object before the DB write so a stale copy never restores the CP.
        $lostTurnControl = 0;
        if (
            $card instanceof \Bga\Games\doomtown\cards\Dude
            && $card->TurnControl > 0
            && $card->TurnControlLocation !== ''
            && $card->TurnControlLocation !== $location
        ) {
            // WHY clearTurnControlOnDude: refresh + EventCardControlChanged (Miranda) + World sync.
            $lostTurnControl = $this->clearTurnControlOnDude($card, 0);
        } else {
            $this->updateCardObjectInDb($card);
        }
        // WHY: Keep World RAM coherent so a later IsUpdated flush cannot rewrite
        // a pre-move Location over the deck seat.
        if (isset($this->world)) {
            $this->world->addCardToWorld($card);
        }
        // WHY: Notify only when the dude stays in play — discard / ace notifs already carry
        // the refreshed control total, and a stats repaint for a leaving card is noise.
        if ($lostTurnControl > 0 && !$this->isDiscardOrBootHillLocation($location)) {
            $this->notifyDudeTurnControlEnded($card);
        }
        // WHY here (not only in actMoveDude): every path that seats a bullets-for-control
        // Dude on/off a deed (job join, flee, shootout move) must refresh the influence chip
        // + reminder token. Skip leave-play — the card node is going away.
        if (
            $card instanceof \Bga\Games\doomtown\cards\Dude
            && $card->contributesBulletsToDeedControl()
            && !$this->isDiscardOrBootHillLocation($location)
        ) {
            $this->notifyDudeBulletsForControlIfChanged($card, $previousLocation, $location);
        }
        // WHY here: Cattle Market (_24122) +3 value lives on ModifiedValue. Every move
        // path must fold/clear AppliedLocationValueBonus so grit does not need a prior hover.
        // Leave-play skips — resetCard on discard/ace restores Rank+KF ModifiedValue.
        if (
            $card instanceof \Bga\Games\doomtown\cards\Dude
            && !$this->isDiscardOrBootHillLocation($location)
            && is_callable([$this, 'refreshDudeLocationValue'])
        ) {
            $this->refreshDudeLocationValue($card);
        }
        // WHY here: Hustings (_24110) keys off unbooted-at-home. Every Dude move that
        // stays in play must re-fold deed influence (enter/leave Home-*). Leave-play
        // skips — resetCard restores printed Influence.
        if (
            $card instanceof \Bga\Games\doomtown\cards\Dude
            && $card->isInPlay()
            && is_callable([$this, 'refreshDudeAttachmentBonuses'])
        ) {
            $this->refreshDudeAttachmentBonuses($card, $card->Id);
        }
        // WHY after the move notifs: the Bobo bullet log reads as a consequence of the dude
        // entering or leaving. Only in-play edges matter; in-play → in-play moves are silent.
        if (
            $card instanceof \Bga\Games\doomtown\cards\Dude
            && $wasInPlay !== $card->isInPlay()
            && is_callable([$this, 'refreshInPlayAbilityBulletBonuses'])
        ) {
            $this->refreshInPlayAbilityBulletBonuses($card);
        }
        // WHY: Mount Moriah (_24120) spell cost keys off a caster standing at the seat.
        // Enter / leave / in-play moves change the cheapest learn cost overlay.
        if (
            $card instanceof \Bga\Games\doomtown\cards\Dude
            && ($wasInPlay || $card->isInPlay())
            && is_callable([$this, 'notifyAllPlayersHandCostsChanged'])
        ) {
            $this->notifyAllPlayersHandCostsChanged();
        }

        return $card;
    }

    public function isDiscardOrBootHillLocation(string $location): bool
    {
        return str_starts_with($location, 'Discard-') || str_starts_with($location, 'BootHill-');
    }

    /**
     * Grant a keyword in play (e.g. "Huckster 2") and queue EventDudeKeywordChanged
     * when the Dude's effective rating for that keyword actually changes.
     *
     * Caller drains world events. WHY not refresh listeners here: cards such as Bobo
     * (_24045) react in handleEvent, so a missing drain is visible in tests.
     * WHY GrantedKeywords: printed Keywords stay the constructor list.
     *
     * @param string $keywordLabel Full label, already clienttranslate'd by the caller
     *        when it is player-facing ("Huckster 2").
     */
    public function grantKeywordToDude(Dude $dude, string $keywordLabel, int $sourceId = 0): void
    {
        $keywordLabel = trim($keywordLabel);
        if ($keywordLabel === '') {
            return;
        }

        $base = Card::keywordBaseName($keywordLabel);
        $previous = $dude->getKeywordRating($base);
        if (!in_array($keywordLabel, $dude->GrantedKeywords, true)) {
            $dude->GrantedKeywords[] = $keywordLabel;
        }
        $rating = $dude->getKeywordRating($base);
        if ($previous === $rating) {
            // Grant stored, but the effective rating did not move (already had this or higher).
            $this->updateCardObjectInDb($dude);
            if (isset($this->world)) {
                $this->world->addCardToWorld($dude);
            }
            return;
        }

        $this->persistKeywordChange($dude, $base, $previous, $rating, $sourceId);
    }

    /**
     * Drop every granted copy of a base keyword and queue EventDudeKeywordChanged
     * when the effective rating changes. Printed keywords stay.
     */
    public function removeGrantedKeywordFromDude(Dude $dude, string $keyword, int $sourceId = 0): void
    {
        $base = Card::keywordBaseName($keyword);
        $previous = $dude->getKeywordRating($base);
        $kept = [];
        foreach ($dude->GrantedKeywords as $label) {
            if (Card::keywordBaseName($label) !== $base) {
                $kept[] = $label;
            }
        }
        $dude->GrantedKeywords = $kept;
        $rating = $dude->getKeywordRating($base);
        if ($previous === $rating) {
            $this->updateCardObjectInDb($dude);
            if (isset($this->world)) {
                $this->world->addCardToWorld($dude);
            }
            return;
        }

        $this->persistKeywordChange($dude, $base, $previous, $rating, $sourceId);
    }

    /**
     * Persist a keyword rating change and queue the World event.
     * WHY buildWorld first: a later getCardById must not rebuild RAM and drop this instance.
     */
    private function persistKeywordChange(
        Dude $dude,
        string $keyword,
        ?int $previousRating,
        ?int $rating,
        int $sourceId
    ): void {
        $dude->IsUpdated = true;
        $this->updateCardObjectInDb($dude);
        if (!isset($this->world)) {
            return;
        }
        $this->world->buildWorld();
        $this->world->addCardToWorld($dude);
        $this->world->queueEvent(EventFactory::createDudeKeywordChangedEvent(
            $dude->Id,
            (int) $dude->ControllerId,
            $keyword,
            $previousRating,
            $rating,
            $sourceId
        ));
    }

    /**
     * Clear every Used ability flag on a card that is leaving play for the discard
     * pile / Boot Hill (a card there is a fresh card if it is ever reshuffled and
     * redrawn). WHY here: all discard/ace paths go through moveCard, and the flag is
     * persisted with the card, so without this a reshuffled Action (or a dude that
     * was aced mid-turn) would come back permanently Used. Queues an ActionUsed
     * (used=false) per cleared ability so open hovers drop the strikethrough.
     *
     * @return int number of abilities cleared
     */
    public function clearUsedAbilities(Card $card): int
    {
        $abilities = [];
        if ($card instanceof \Bga\Games\doomtown\cards\IHasActions) {
            $abilities = array_merge($abilities, $card->getActions());
        }
        if ($card instanceof \Bga\Games\doomtown\cards\IHasReacts) {
            $abilities = array_merge($abilities, $card->getReacts());
        }

        $cleared = 0;
        foreach ($abilities as $ability) {
            if (!($ability->Used ?? false)) {
                continue;
            }
            $ability->Used = false;
            $cleared++;
            if (isset($this->world)) {
                $this->world->queueEvent(
                    EventFactory::createActionUsedEvent(
                        (int) $card->ControllerId,
                        $card->Id,
                        $ability->Id,
                        false
                    )
                );
            }
        }
        if ($cleared > 0) {
            $card->IsUpdated = true;
        }

        return $cleared;
    }

    /**
     * Pull the top card of Deck-{id} for a skill test / pull effect (DT2e).
     * Empty deck → shuffle discard first. Reveals publicly via `cardPulled`.
     * Caller must {@see finishPull()} after resolving the pull's effect.
     */
    public function pullTopCardFromPlayerDeck(int $playerId): Card
    {
        $deckLocation = $this->getPlayerDeckName($playerId);
        if ($this->cards->countCardsInLocation($deckLocation) === 0) {
            $this->shufflePlayerDiscardIntoPlayerDeck($playerId);
        }

        $cardInfo = $this->cards->getCardOnTop($deckLocation);
        if ($cardInfo === null) {
            throw new SystemException("Player {$playerId} has no cards left to pull");
        }

        $card = $this->getCardObjectFromDb((int) $cardInfo['id']);
        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $this->getPlayerNameById($playerId);

        // WHY: Pulls resolve by suit/value (rulebook §Pulls) — log the face next to
        // the card name so spectators see the result without opening the badge.
        // Jokers have no printed face until chosen; keep the name-only message.
        $args = [
            'player_id' => $playerId,
            'player_name' => $playerName,
            'card_id' => $card->Id,
            'card_inject_code' => $card->getInjectCode(),
            'card' => $card->getPropertyArray($this),
        ];
        $message = clienttranslate('${player_name} pulls ${card_inject_code}');
        if ($card->Suit !== null && $card->Rank !== null) {
            $args['card_face'] = PokerHand::formatFace((int) $card->Rank, (string) $card->Suit);
            $message = clienttranslate('${player_name} pulls ${card_inject_code} (${card_face})');
        }

        $this->notifyAllPlayers('cardPulled', $message, $args);

        return $card;
    }

    /**
     * After a pull resolves: discard normally, or ace a Joker (printed "Ace the joker after use").
     */
    public function finishPull(int $playerId, Card $card): void
    {
        if ($card instanceof \Bga\Games\doomtown\cards\Joker) {
            $card->aceAfterPull($this, $playerId);

            return;
        }

        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $this->getPlayerNameById($playerId);

        $discardLocation = $this->getPlayerDiscardName($playerId);
        $this->moveCard($card->Id, $discardLocation, $playerId, $card);
        $this->notifyAllPlayers(
            'cardDiscardedFromDeck',
            clienttranslate('${player_name} discards ${card_inject_code} from their deck'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_id' => $card->Id,
                'card_inject_code' => $card->getInjectCode(),
                'card' => $card->getPropertyArray($this),
                'discard' => $this->getCardPropertiesInPlayerDiscard($playerId),
            ]
        );
        $this->notifyPlayerDeckCount($playerId);
    }

    /**
     * Reusable pull start for skill tests (Gadgets, Spells, card effects):
     * draws the top card of Deck-{playerId} (reshuffling discard if empty),
     * logs `cardPulled`, and stashes `Game::PULL_CARD_ID` for finish/Joker flow.
     */
    public function startPull(int $playerId): Card
    {
        $pull = $this->pullTopCardFromPlayerDeck($playerId);
        $this->globals->set(Game::PULL_CARD_ID, $pull->Id);

        return $pull;
    }

    /**
     * Start a skill-test pull: log the skill test + needed pull value BEFORE
     * revealing the pulled card (so if a Joker is pulled, the player already sees
     * the target value in the game log before choosing 1–13), then draw & stash via `startPull`.
     */
    public function startSkillPull(int $playerId, Dude $dude, string $skill, int $difficulty): Card
    {
        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $this->getPlayerNameById($playerId);
        $rating = $dude->getKeywordRating($skill) ?? 0;
        $neededPull = max(0, $difficulty - $rating);

        $this->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} attempts a ${skill} skill test with ${dude_inject_code} (difficulty ${difficulty}, skill ${rating} — needs pull ${needed_pull}+)'),
            [
                'i18n' => ['skill'],
                'player_id' => $playerId,
                'player_name' => $playerName,
                'skill' => $skill,
                'dude_inject_code' => $dude->getInjectCode(),
                'difficulty' => $difficulty,
                'rating' => $rating,
                'needed_pull' => $neededPull,
            ]
        );

        return $this->startPull($playerId);
    }

    /**
     * Complete a skill-test pull started by `startSkillPull` / `startPull`:
     * optionally announces Joker value, evaluates pullValue + skill rating vs difficulty,
     * discards/aces the pulled card via `finishPull`, clears `PULL_CARD_ID`, and logs outcome.
     *
     * @return array{total: int, success: bool, margin: int, rating: int, neededPull: int}
     */
    public function completeSkillPull(
        int $playerId,
        Dude $dude,
        string $skill,
        int $difficulty,
        int $pullValue,
        bool $announceJoker = false
    ): array {
        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $this->getPlayerNameById($playerId);

        if ($announceJoker) {
            $this->notifyAllPlayers(
                'message',
                clienttranslate('${player_name} sets the Joker pull to value ${value}'),
                [
                    'player_id' => $playerId,
                    'player_name' => $playerName,
                    'value' => $pullValue,
                ]
            );
        }

        $result = $this->resolveSkillTest($dude, $skill, $difficulty, $pullValue);

        $pullId = (int) $this->globals->get(Game::PULL_CARD_ID, 0);
        if ($pullId > 0) {
            $pull = $this->getCardObjectFromDb($pullId);
            if ($pull !== null) {
                $this->finishPull($playerId, $pull);
            }
            $this->globals->set(Game::PULL_CARD_ID, 0);
        }

        $this->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} ${skill} skill test: ${total} vs ${difficulty} (${outcome})'),
            [
                'i18n' => ['skill', 'outcome'],
                'player_id' => $playerId,
                'player_name' => $playerName,
                'skill' => $skill,
                'total' => $result['total'],
                'difficulty' => $difficulty,
                'outcome' => $result['success']
                    ? clienttranslate('success')
                    : clienttranslate('failure'),
            ]
        );

        return $result;
    }

    /**
     * DT2e skill test: pull value + skill rating vs difficulty.
     * Rating missing → treat as 0 (caller should gate on skill presence).
     *
     * @return array{total: int, success: bool, margin: int, rating: int, neededPull: int}
     */
    public function resolveSkillTest(Dude $caster, string $skill, int $difficulty, int $pullValue): array
    {
        $rating = $caster->getKeywordRating($skill) ?? 0;
        $total = $pullValue + $rating;
        $margin = $total - $difficulty;
        $neededPull = max(0, $difficulty - $rating);

        return [
            'total' => $total,
            'success' => $total >= $difficulty,
            'margin' => $margin,
            'rating' => $rating,
            'neededPull' => $neededPull,
        ];
    }

    /**
     * Discard the top `$count` cards of Deck-{id} into Discard-{id}.
     * Empty deck → shuffle discard first (same as draw). Stops early if both piles empty
     * so forced mills cannot soft-lock the game.
     *
     * @return list<Card>
     */
    public function discardTopCardsFromPlayerDeck(int $playerId, int $count): array
    {
        if ($count <= 0) {
            return [];
        }

        $deckLocation = $this->getPlayerDeckName($playerId);
        $discardLocation = $this->getPlayerDiscardName($playerId);
        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $this->getPlayerNameById($playerId);
        $discarded = [];

        for ($i = 0; $i < $count; $i++) {
            if ($this->cards->countCardsInLocation($deckLocation) === 0) {
                if ($this->cards->countCardsInLocation($discardLocation) === 0) {
                    break;
                }
                $this->shufflePlayerDiscardIntoPlayerDeck($playerId);
            }

            $cardInfo = $this->cards->getCardOnTop($deckLocation);
            if ($cardInfo === null) {
                break;
            }

            $card = $this->moveCard((int) $cardInfo['id'], $discardLocation, $playerId);
            $discarded[] = $card;

            $this->notifyAllPlayers(
                'cardDiscardedFromDeck',
                clienttranslate('${player_name} discards ${card_inject_code} from their deck'),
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

        if ($discarded !== []) {
            $this->notifyPlayerDeckCount($playerId);
        }

        return $discarded;
    }

    /**
     * Draw one card from a player's deck into their private play hand.
     * Empty deck → shuffle Discard-{id} into Deck-{id} first (DT2e / 7s5s pattern).
     */
    public function playerDrawCard(int $playerId): Card
    {
        return $this->playerDrawCardTo($playerId, $this->getPlayerHandName($playerId));
    }

    /**
     * Draw one card from a player's deck into `$location`.
     * Empty deck → shuffle Discard-{id} into Deck-{id} first (DT2e / 7s5s pattern).
     */
    public function playerDrawCardTo(int $playerId, string $location): Card
    {
        $deckLocation = $this->getPlayerDeckName($playerId);
        if ($this->cards->countCardsInLocation($deckLocation) === 0) {
            $this->shufflePlayerDiscardIntoPlayerDeck($playerId);
        }

        $cardInfo = $this->cards->getCardOnTop($deckLocation);
        if ($cardInfo === null) {
            throw new SystemException("Player {$playerId} has no cards left to draw");
        }

        $card = $this->moveCard((int) $cardInfo['id'], $location, $playerId);
        $card->ControllerId = $playerId;
        $card->OwnerId = $card->OwnerId ?: $playerId;
        $this->updateCardObjectInDb($card);

        return $card;
    }

    /**
     * Move Discard-{id} into Deck-{id}, shuffle, and announce (7s5s structure).
     */
    public function shufflePlayerDiscardIntoPlayerDeck(int $playerId): void
    {
        $deckLocation = $this->getPlayerDeckName($playerId);
        $discardLocation = $this->getPlayerDiscardName($playerId);

        while ($this->cards->countCardsInLocation($discardLocation) > 0) {
            $cardInfo = $this->cards->getCardOnTop($discardLocation);
            if ($cardInfo === null) {
                break;
            }
            $cardId = (int) $cardInfo['id'];
            $card = $this->getCardObjectFromDb($cardId);
            $card->ControllerId = $card->OwnerId ?: $playerId;
            $this->moveCard($cardId, $deckLocation, 0, $card);
        }

        if ($this->cards->countCardsInLocation($deckLocation) === 0) {
            throw new SystemException("Player {$playerId} has an empty deck and discard");
        }

        $this->cards->shuffle($deckLocation);

        $this->notifyAllPlayers(
            'playerDiscardShuffled',
            clienttranslate('${player_name}\'s discard pile is shuffled into their deck'),
            [
                'player_id' => $playerId,
                'player_name' => $this->getPlayerNameById($playerId),
                'deckCount' => $this->cards->countCardsInLocation($deckLocation),
                'discard' => [],
            ]
        );
    }

    /**
     * DRAW PLAY HANDS setup helper — shuffle then draw `$count` cards.
     *
     * @return list<Card>
     */
    public function drawPlayHand(int $playerId, int $count = 5): array
    {
        $this->cards->shuffle($this->getPlayerDeckName($playerId));

        $drawn = [];
        for ($i = 0; $i < $count; $i++) {
            $drawn[] = $this->playerDrawCard($playerId);
        }

        return $drawn;
    }

    /**
     * Gamblin' / shootout helper — draw `$count` cards into GamblingHand-{id}.
     * Does not reshuffle the deck first (play hand already sits aside in Hand-{id}).
     *
     * @return list<Card>
     */
    public function drawGamblingHand(int $playerId, int $count = 5): array
    {
        $location = $this->getPlayerGamblingHandName($playerId);
        $drawn = [];
        for ($i = 0; $i < $count; $i++) {
            $drawn[] = $this->playerDrawCardTo($playerId, $location);
        }

        return $drawn;
    }

    /**
     * Move GamblingHand-{id} cards out of the draw hand after resolution:
     * Jokers are aced to Boot Hill ("Ace the joker after use"); other cards
     * move into their owner's Discard-{id} and are announced in the log.
     *
     * @return list<Card>
     */
    public function discardGamblingHand(int $playerId): array
    {
        $from = $this->getPlayerGamblingHandName($playerId);
        $discarded = [];
        $removed = [];
        foreach ($this->cards->getCardsInLocation($from) as $row) {
            $card = $this->getCardObjectFromDb((int) $row['id']);
            if ($card instanceof \Bga\Games\doomtown\cards\Joker) {
                $card->aceAfterDrawHand($this, $playerId);
                $removed[] = $card;
                continue;
            }
            // WHY owner: an exchanged draw hand (Quickdraw Handgun _24165) holds the
            // opponent's cards, which still belong in their owner's discard pile.
            $ownerId = (int) $card->OwnerId > 0 ? (int) $card->OwnerId : $playerId;
            $this->moveCard($card->Id, $this->getPlayerDiscardName($ownerId), $ownerId, $card);
            $discarded[] = $card;
            $removed[] = $card;
        }
        $this->setDrawHandConsideredLegal($playerId, false);
        // WHY here: all four callers (Lowball resolve/redraw, shootout draw, shootout
        // round end) funnel through this method, so one log line covers every path.
        $this->notifyCardsDiscarded($playerId, $discarded);

        return $removed;
    }

    /** Whether a card effect makes this player's current draw hand legal. */
    public function isDrawHandConsideredLegal(int $playerId): bool
    {
        return in_array($playerId, $this->getDrawHandsConsideredLegal(), true);
    }

    public function setDrawHandConsideredLegal(int $playerId, bool $legal): void
    {
        $ids = $this->getDrawHandsConsideredLegal();
        $has = in_array($playerId, $ids, true);
        if ($legal === $has) {
            return;
        }
        if ($legal) {
            $ids[] = $playerId;
        } else {
            $ids = array_values(array_filter($ids, static fn(int $id): bool => $id !== $playerId));
        }
        $this->globals->set(Game::DRAW_HANDS_CONSIDERED_LEGAL, json_encode($ids));
    }

    public function clearDrawHandsConsideredLegal(): void
    {
        $this->globals->set(Game::DRAW_HANDS_CONSIDERED_LEGAL, '[]');
    }

    /**
     * @return list<int>
     */
    private function getDrawHandsConsideredLegal(): array
    {
        $raw = $this->globals->get(Game::DRAW_HANDS_CONSIDERED_LEGAL, '[]');
        $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];

        return is_array($decoded) ? array_values(array_map('intval', $decoded)) : [];
    }

    /**
     * Game-log line for cards that just went to a player's discard pile and have no
     * dedicated discard notification of their own (shootout / Lowball draw hands).
     * Log-only: the client has no handler, so no animation or state change rides on it.
     * No-op for an empty list so callers can pass "whatever got discarded".
     *
     * @param list<Card> $cards
     * @param string|null $message Optional replacement format; must use ${cards_inject_code}.
     */
    public function notifyCardsDiscarded(int $playerId, array $cards, ?string $message = null): void
    {
        if ($cards === []) {
            return;
        }

        $this->notifyAllPlayers(
            'cardsDiscarded',
            $message ?? clienttranslate('${player_name} discards ${cards_inject_code}'),
            [
                'player_id' => $playerId,
                'player_name' => $this->getPlayerNameById($playerId),
                // WHY joined string: the client regex turns every [id:type:Title(img)]
                // token in the final log string into a badge, so one arg carries N cards.
                'cards_inject_code' => implode(
                    ', ',
                    array_map(static fn(Card $card): string => $card->getInjectCode(), $cards)
                ),
                // Hydrates hover for cards opponents have not seen (private draw hands).
                'cards' => array_map(
                    fn(Card $card): array => $card->getPropertyArray($this),
                    $cards
                ),
            ]
        );
    }

    /**
     * BUILD_TABLE: place each outfit at home, fill draw decks, set starting ghost rock.
     */
    public function buildDecks(): void
    {
        $players = $this->loadPlayersBasicInfos();
        foreach ($players as $playerId => $player) {
            $playerId = (int) $playerId;

            $result = $this->getObjectFromDB(
                "SELECT deck_source FROM player WHERE player_id = {$playerId}"
            );
            $deck = json_decode($result['deck_source'] ?? '');

            // WHY: Null here used to wedge setup after a zombie pick without deck_source.
            if ($deck === null) {
                throw new SystemException("Player {$playerId} has no valid deck_source during buildDecks");
            }

            $home = $this->getPlayerHomeName($playerId);
            $outfit = $this->createCardInLocation((string) $deck->outfit, $home, $playerId, $playerId);
            if (!$outfit instanceof Outfit) {
                throw new SystemException("Deck outfit {$deck->outfit} is not an Outfit card");
            }

            $stash = $outfit->Wealth;
            $this->DbQuery(
                "UPDATE player SET outfit_card_id = {$outfit->Id}, " .
                "player_stash = {$stash} " .
                "WHERE player_id = {$playerId}"
            );

            $deckCount = 0;
            foreach ($deck->deck as $entry) {
                $deckCount += (int) $entry->count;
            }

            // Announce starter picks only after every player has chosen.
            $this->notifyAllPlayers(
                'deckChosen',
                clienttranslate('${player_name} chose ${deck_name}'),
                [
                    'player_id' => $playerId,
                    'player_name' => $player['player_name'],
                    'deck_id' => $deck->id,
                    'deck_name' => $deck->name,
                    'gang' => $deck->gang,
                    'outfit' => $deck->outfit,
                    'i18n' => ['deck_name'],
                ]
            );

            $this->notifyAllPlayers(
                'playOutfit',
                clienttranslate('${player_name} is playing <strong>${gang}</strong> with ${outfit_inject_code}.'),
                [
                    'player_name' => $player['player_name'],
                    'gang' => $deck->gang,
                    'outfit_inject_code' => $outfit->getInjectCode(),
                    'player_id' => $playerId,
                    'player_color' => $player['player_color'],
                    'outfit' => $outfit->getPropertyArray($this),
                    'stash' => $stash,
                    'deckCount' => $deckCount,
                    'i18n' => ['gang'],
                ]
            );

            $drawLocation = $this->getPlayerDeckName($playerId);
            foreach ($deck->deck as $entry) {
                $count = (int) $entry->count;
                for ($i = 0; $i < $count; $i++) {
                    $this->createCardInLocation((string) $entry->id, $drawLocation, $playerId, $playerId);
                }
            }
            $this->cards->shuffle($drawLocation);
        }
    }
}
