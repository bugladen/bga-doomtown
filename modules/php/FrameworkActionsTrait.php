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
 * FrameworkActionsTrait.php
 *
 * Player-facing act* handlers (auto-wired from the client).
 *
 */
declare(strict_types=1);

namespace Bga\Games\doomtown;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Outfit;
use Bga\Games\doomtown\EventFactory;

trait FrameworkActionsTrait
{
    /**
     * Player picks a starter deck. Canonical card lists come from StarterDecks
     * (client deck_json is ignored for starters).
     */
    public function actPickDeck(string $deck_type, string $deck_id, string $deck_json = ''): void
    {
        $this->checkAction('actPickDeck');

        $playerId = (int) $this->getCurrentPlayerId();

        $existing = $this->getUniqueValueFromDB(
            "SELECT deck_source FROM player WHERE player_id = {$playerId}"
        );
        if ($existing !== null && $existing !== '') {
            throw new UserException(clienttranslate('You already chose a deck'));
        }

        if ($deck_type !== 'starter') {
            throw new UserException(clienttranslate('Invalid deck type'));
        }

        $deck = $this->findStarterDeckById($deck_id);
        if ($deck === null) {
            throw new UserException(clienttranslate('Invalid starter deck'));
        }

        $deckJson = addslashes(json_encode($deck));
        $safeOutfit = addslashes((string) $deck->outfit);

        self::DbQuery(
            "UPDATE player SET deck_source = '{$deckJson}', player_outfit = '{$safeOutfit}' WHERE player_id = {$playerId}"
        );

        // WHY: Keep choices private until buildDecks announces every pick together.
        // Multiple players may choose the same starter deck / gang.
        $this->notifyPlayer(
            $playerId,
            'message',
            clienttranslate('Private: You have chosen ${deck_name} as your starter deck.'),
            [
                'i18n' => ['deck_name'],
                'deck_name' => $deck->name,
            ]
        );

        $this->gamestate->setPlayerNonMultiactive($playerId, 'deckPicked');
    }

    /**
     * Confirm starting gang selected from this player's chosen deck.
     * $card_ids is a comma-separated list of card instance ids (may be empty).
     */
    public function actChooseStartingDudes(string $card_ids = ''): void
    {
        $this->checkAction('actChooseStartingDudes');

        $playerId = (int) $this->getCurrentPlayerId();
        $selectedIds = $this->parseCardIdList($card_ids);
        $handLocation = $this->getPlayerHandName($playerId);
        $home = $this->getPlayerHomeName($playerId);

        $handCards = [];
        foreach ($this->cards->getCardsInLocation($handLocation) as $row) {
            $handCards[(int) $row['id']] = $this->getCardObjectFromDb((int) $row['id']);
        }

        $selected = [];
        foreach ($selectedIds as $id) {
            if (!isset($handCards[$id])) {
                throw new UserException(clienttranslate('That card is not available from your deck'));
            }
            $selected[$id] = $handCards[$id];
        }

        $dudes = [];
        $coreDeeds = [];
        $grifterCount = 0;
        $totalCost = 0;
        /** @var array<string, true> */
        $seenUniqueTitles = [];

        foreach ($selected as $card) {
            if ($card instanceof Dude) {
                if (!$card->canBeInStartingGang()) {
                    throw new UserException(sprintf(
                        clienttranslate('%s cannot be in your starting gang'),
                        $card->Title
                    ));
                }
                if ($card->isUnique()) {
                    if (isset($seenUniqueTitles[$card->Title])) {
                        throw new UserException(sprintf(
                            clienttranslate('You cannot hire more than one copy of %s'),
                            $card->Title
                        ));
                    }
                    $seenUniqueTitles[$card->Title] = true;
                }
                if ($card->hasKeyword('Grifter')) {
                    $grifterCount++;
                }
                $dudes[] = $card;
                $totalCost += (int) ($card->Cost ?? 0);
                continue;
            }

            if ($card instanceof Deed && $card->hasKeyword('Core')) {
                if ($card->isUnique()) {
                    if (isset($seenUniqueTitles[$card->Title])) {
                        throw new UserException(sprintf(
                            clienttranslate('You cannot hire more than one copy of %s'),
                            $card->Title
                        ));
                    }
                    $seenUniqueTitles[$card->Title] = true;
                }
                $coreDeeds[] = $card;
                $totalCost += (int) ($card->Cost ?? 0);
                continue;
            }

            throw new UserException(clienttranslate('Only Dudes and Core Deeds can be selected'));
        }

        if (count($dudes) > 5) {
            throw new UserException(clienttranslate('You may select at most five dudes'));
        }
        if (count($coreDeeds) > 1) {
            throw new UserException(clienttranslate('You may select only one Core deed'));
        }
        if ($grifterCount > 1) {
            throw new UserException(clienttranslate('You may select only one Grifter'));
        }

        $stash = (int) $this->getUniqueValueFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );
        if ($totalCost > $stash) {
            throw new UserException(clienttranslate('Total cost cannot exceed your Stash'));
        }

        $outfitGangCode = $this->getOutfitGangCode($playerId);
        foreach ($dudes as $dude) {
            if (!$this->dudeMatchesOutfitOrDrifter($dude, $outfitGangCode)) {
                throw new UserException(sprintf(
                    clienttranslate('%s is not a member of your faction or a drifter'),
                    $dude->Title
                ));
            }
        }

        $remaining = $stash - $totalCost;
        $this->DbQuery(
            "UPDATE player SET player_stash = {$remaining} WHERE player_id = {$playerId}"
        );

        foreach ($dudes as $dude) {
            $this->moveCard($dude->Id, $home, $playerId, $dude);
        }

        $pendingDeed = null;
        if ($coreDeeds !== []) {
            $deed = $coreDeeds[0];
            // Stay in hand until the player picks left/right of the Outfit.
            $this->setPendingCoreDeed($playerId, $deed->Id);
            $pendingDeed = $deed->getPropertyArray($this);
        } else {
            $this->setPendingCoreDeed($playerId, 0);
        }

        $deck = $this->getPlayerDeckName($playerId);
        foreach ($handCards as $id => $card) {
            if (isset($selected[$id])) {
                continue;
            }
            $this->moveCard($card->Id, $deck, 0, $card);
        }

        // WHY: Keep spend + board reveal private until every player finishes
        // (same simultaneous-choice pattern as actPickDeck → buildDecks).
        $this->notifyPlayer(
            $playerId,
            'startingGangConfirmed',
            clienttranslate('Private: You hired your starting gang.'),
            [
                'player_id' => $playerId,
                'pending_deed' => $pendingDeed,
            ]
        );

        $this->gamestate->setPlayerNonMultiactive($playerId, 'startingDudesChosen');
    }

    /**
     * Player has reviewed their Lowball hand; when all confirm → GAMBLIN_RESOLUTION.
     */
    public function actConfirmGamblin(): void
    {
        $this->checkAction('actConfirmGamblin');
        $playerId = (int) $this->getCurrentPlayerId();
        $this->gamestate->setPlayerNonMultiactive($playerId, 'gamblinDone');
    }

    /**
     * UPKEEP_DISCARD_DUDES — discard selected unpaid Dudes (DT2e: discard pile, not Boot Hill).
     * Remaining ModifiedUpkeep must fit Stash. Zero-upkeep Dudes cannot be discarded this way.
     *
     * @param string $card_ids Comma-separated instance ids to discard
     */
    public function actConfirmUpkeepDiscard(string $card_ids = ''): void
    {
        $this->checkAction('actConfirmUpkeepDiscard');

        $playerId = (int) $this->getCurrentPlayerId();
        $selectedIds = $this->parseCardIdList($card_ids);
        $inPlay = [];
        foreach ($this->getInPlayDudesForPlayer($playerId) as $dude) {
            $inPlay[$dude->Id] = $dude;
        }

        $discarding = [];
        foreach ($selectedIds as $id) {
            if (!isset($inPlay[$id])) {
                throw new UserException(clienttranslate('That Dude is not in play under your control'));
            }
            $dude = $inPlay[$id];
            if ($dude->ModifiedUpkeep <= 0) {
                throw new UserException(clienttranslate('You cannot discard a Dude with zero upkeep this way'));
            }
            $discarding[$id] = $dude;
        }

        $remainingUpkeep = 0;
        foreach ($inPlay as $id => $dude) {
            if (isset($discarding[$id])) {
                continue;
            }
            $remainingUpkeep += $dude->ModifiedUpkeep;
        }

        $row = $this->getObjectFromDB(
            "SELECT player_stash, player_bank_debt " .
            "FROM player WHERE player_id = {$playerId}"
        );
        $stash = (int) ($row['player_stash'] ?? 0);
        $bankDebt = (int) ($row['player_bank_debt'] ?? 0);
        // WHY: DT2e — unresolved bank debt blocks paying Dude upkeep.
        $stashForDudes = $bankDebt > 0 ? 0 : $stash;
        if ($remainingUpkeep > $stashForDudes) {
            throw new UserException(clienttranslate('You must discard enough Dudes to afford the remaining upkeep'));
        }

        foreach ($discarding as $dude) {
            $ownerId = $dude->OwnerId > 0 ? $dude->OwnerId : $playerId;
            $this->world->queueEvent(EventFactory::createCardDiscardedFromPlayEvent(
                $ownerId,
                $dude->Id,
                $dude->Location,
                0,
                false
            ));
        }

        $this->gamestate->nextState('discardEvents');
    }

    /**
     * Place the pending Core deed left or right of the Outfit.
     */
    public function actChooseCoreDeedSide(string $side): void
    {
        $this->checkAction('actChooseCoreDeedSide');

        $playerId = (int) $this->getCurrentPlayerId();
        $side = strtolower(trim($side));
        if ($side !== 'left' && $side !== 'right') {
            throw new UserException(clienttranslate('Choose left or right of your Outfit'));
        }

        $pending = $this->getPendingCoreDeeds();
        if (!isset($pending[$playerId])) {
            throw new UserException(clienttranslate('You have no Core deed to place'));
        }

        $deedId = $pending[$playerId];
        $deed = $this->getCardObjectFromDb($deedId);
        if (!$deed instanceof Deed || !$deed->hasKeyword('Core')) {
            throw new UserException(clienttranslate('Pending Core deed is invalid'));
        }

        $location = $side === 'left'
            ? $this->getPlayerStreetLeftName($playerId)
            : $this->getPlayerStreetRightName($playerId);

        $this->moveCard($deed->Id, $location, $playerId, $deed);
        $this->setPendingCoreDeed($playerId, 0);

        $props = $deed->getPropertyArray($this);
        $props['streetSide'] = $side;

        $this->notifyAllPlayers(
            'playDeed',
            clienttranslate('${player_name} plays ${deed_name} to the ${side} of their Outfit'),
            [
                'i18n' => ['deed_name', 'side'],
                'player_id' => $playerId,
                'player_name' => $this->getCurrentPlayerName(),
                'deed_name' => $deed->Title,
                'side' => $side === 'left' ? clienttranslate('left') : clienttranslate('right'),
                'deed' => $props,
            ]
        );

        $this->gamestate->setPlayerNonMultiactive($playerId, 'coreDeedPlaced');
    }

    /**
     * Shared by every event-loop playerReaction state (7s5s pattern).
     * Card React handlers fill this in; scaffold returns to the events hub.
     */
    public function actReactionForState(string $reactionId): void
    {
        $this->checkAction('actReactionForState');
        $this->gamestate->nextState('done');
    }

    /**
     * Shared by every event-loop playerPayForReaction state.
     */
    public function actPayForReaction(string $payWithCards = ''): void
    {
        $this->checkAction('actPayForReaction');
        $this->gamestate->nextState('paid');
    }

    /**
     * Return from pay-for-React UI to the reaction picker.
     */
    public function actBack(): void
    {
        $this->checkAction('actBack');
        $this->gamestate->nextState('back');
    }

    /**
     * Dealer picks which simultaneous React is released next.
     */
    public function actChooseNextReaction(string $eventIds = ''): void
    {
        $this->checkAction('actChooseNextReaction');
        $this->gamestate->nextState('');
    }

    /**
     * @return list<int>
     */
    private function parseCardIdList(string $cardIds): array
    {
        $cardIds = trim($cardIds);
        if ($cardIds === '') {
            return [];
        }

        $ids = [];
        foreach (preg_split('/\s*,\s*/', $cardIds) as $part) {
            if ($part === '' || !ctype_digit($part)) {
                throw new UserException(clienttranslate('Invalid card selection'));
            }
            $id = (int) $part;
            if (isset($ids[$id])) {
                throw new UserException(clienttranslate('Duplicate card in selection'));
            }
            $ids[$id] = $id;
        }

        return array_values($ids);
    }

    private function getOutfitGangCode(int $playerId): string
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

    private function dudeMatchesOutfitOrDrifter(Dude $dude, string $outfitGangCode): bool
    {
        if ($dude->GangCode === 'neutral' || $dude->GangLetter === '-') {
            return true;
        }

        return $dude->GangCode === $outfitGangCode;
    }
}
