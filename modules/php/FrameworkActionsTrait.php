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
use Bga\Games\doomtown\cards\Card;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\Spell;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\IHasReacts;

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
        $returnedIds = [];
        foreach ($handCards as $id => $card) {
            if (isset($selected[$id])) {
                continue;
            }
            $this->moveCard($card->Id, $deck, 0, $card);
            $returnedIds[] = (int) $card->Id;
        }
        $deckCount = (int) $this->cards->countCardsInLocation($deck);

        // WHY: Keep spend + board reveal private until every player finishes
        // (same simultaneous-choice pattern as actPickDeck → buildDecks).
        // returned_ids + deckCount: client slides unpicked candidates into the Draw
        // deck icon (HandStock slideTo) without waiting for the public reveal.
        $this->notifyPlayer(
            $playerId,
            'startingGangConfirmed',
            clienttranslate('Private: You hired your starting gang.'),
            [
                'player_id' => $playerId,
                'pending_deed' => $pendingDeed,
                'returned_ids' => $returnedIds,
                'deckCount' => $deckCount,
            ]
        );
        // Public icon for opponents/spectators (private notif already carries deckCount).
        $this->notifyPlayerDeckCount($playerId);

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
     * Remaining payable upkeep must fit Stash. Zero-upkeep Dudes cannot be discarded this way.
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
            if ($this->getPayableUpkeepForDude($dude, $playerId) <= 0) {
                throw new UserException(clienttranslate('You cannot discard a Dude with zero upkeep this way'));
            }
            $discarding[$id] = $dude;
        }

        $remainingUpkeep = 0;
        foreach ($inPlay as $id => $dude) {
            if (isset($discarding[$id])) {
                continue;
            }
            $remainingUpkeep += $this->getPayableUpkeepForDude($dude, $playerId);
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

        $order = $this->getNextStreetOrder($location);
        $deed->OwnerId = $playerId;
        $deed->ControllerId = $playerId;
        $this->moveCard($deed->Id, $location, $order, $deed);
        $this->updateCardObjectInDb($deed);
        $this->setPendingCoreDeed($playerId, 0);
        // WHY: same Ranch-enter edge as placeBuiltDeed (Cattle Market _24122).
        $this->refreshAllDeedAbilityControl($deed->Id, $deed->Id);
        $this->refreshAllDeedAbilityProduction($deed->Id, $deed->Id);
        $this->notifyAllPlayersHandCostsChanged();
        // WHY: Hustings (_24110) −1 influence starts when the deed enters play.
        $this->refreshAllInPlayDudeAttachmentBonuses($deed->Id);
        $deed = $this->getCardObjectFromDb($deed->Id);
        if (!$deed instanceof Deed) {
            throw new UserException(clienttranslate('Pending Core deed is invalid'));
        }

        $props = $deed->getPropertyArray($this);
        $props['streetSide'] = $side;
        $props['ownerId'] = $playerId;
        $props['controllerId'] = $playerId;

        $controlGained = (int) $deed->ModifiedControl;
        $control = $this->getTotalControlForPlayer($playerId);

        $this->notifyAllPlayers(
            'playDeed',
            clienttranslate('${player_name} plays ${deed_inject_code} to the ${side} of their Outfit (+${control_gained} Control, Control: ${control})'),
            [
                'i18n' => ['side'],
                'player_id' => $playerId,
                'player_name' => $this->getCurrentPlayerName(),
                'deed_inject_code' => $deed->getInjectCode(),
                'side' => $side === 'left' ? clienttranslate('left') : clienttranslate('right'),
                'deed' => $props,
                'control_gained' => $controlGained,
                'control' => $control,
            ]
        );

        $this->gamestate->setPlayerNonMultiactive($playerId, 'coreDeedPlaced');
    }

    /**
     * Enter DT2e 4.5 Build a Deed — only if an affordable deed is in hand.
     */
    public function actPlayDeed(): void
    {
        $this->checkAction('actPlayDeed');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $stash = (int) $this->getUniqueValueFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );
        $hasBuildable = false;
        foreach ($this->cards->getCardsInLocation($this->getPlayerHandName($playerId)) as $row) {
            $card = $this->getCardObjectFromDb((int) $row['id']);
            if ($card instanceof Deed && $this->canBuildDeed($card, $playerId, $stash)) {
                $hasBuildable = true;
                break;
            }
        }
        if (!$hasBuildable) {
            throw new UserException(clienttranslate('You have no deed you can afford to build'));
        }

        $this->gamestate->nextState('buildDeed');
    }

    /**
     * Enter DT2e 4.2 Buy a Goods — only if an affordable goods is in hand and
     * an eligible Dude can attach it.
     */
    public function actBuyGoods(): void
    {
        $this->checkAction('actBuyGoods');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        if ($this->getGoodsAttachableDudesForPlayer($playerId) === []) {
            throw new UserException(clienttranslate('You have no unbooted Dude at a location you control'));
        }

        $stash = (int) $this->getUniqueValueFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );
        $hasBuyable = false;
        foreach ($this->cards->getCardsInLocation($this->getPlayerHandName($playerId)) as $row) {
            $card = $this->getCardObjectFromDb((int) $row['id']);
            if ($card instanceof Goods && $this->canBuyGoods($card, $playerId, $stash)) {
                $hasBuyable = true;
                break;
            }
        }
        if (!$hasBuyable) {
            throw new UserException(clienttranslate('You have no goods you can afford to buy'));
        }

        $this->globals->set(Game::BUY_GOODS_CARD_ID, 0);
        $this->gamestate->nextState('buyGoods');
    }

    /**
     * Enter DT2e 4.1 Recruit a Dude — only if an affordable Dude is in hand.
     */
    public function actRecruitDude(): void
    {
        $this->checkAction('actRecruitDude');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $stash = (int) $this->getUniqueValueFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );
        $hasRecruitable = false;
        foreach ($this->cards->getCardsInLocation($this->getPlayerHandName($playerId)) as $row) {
            $card = $this->getCardObjectFromDb((int) $row['id']);
            if ($card instanceof Dude && $this->canRecruitDude($card, $playerId, $stash)) {
                $hasRecruitable = true;
                break;
            }
        }
        if (!$hasRecruitable) {
            throw new UserException(clienttranslate('You have no Dude you can afford to recruit'));
        }

        $this->gamestate->nextState('recruitDude');
    }

    /**
     * DT2e 4.2 — lock in which affordable goods will be bought, then pick a Dude.
     */
    public function actSelectBuyGoods(int $card_id): void
    {
        $this->checkAction('actSelectBuyGoods');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        if ($card_id <= 0) {
            throw new UserException(clienttranslate('Choose a goods from your hand'));
        }

        $handLocation = $this->getPlayerHandName($playerId);
        $goods = $this->getCardObjectFromDb($card_id);
        if (!$goods instanceof Goods || $goods->Location !== $handLocation) {
            throw new UserException(clienttranslate('That goods is not in your hand'));
        }

        $stash = (int) $this->getUniqueValueFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );
        if (!$this->canBuyGoods($goods, $playerId, $stash)) {
            if ($goods->hasKeyword('Gadget')) {
                throw new UserException(clienttranslate('Gadgets must be invented, not bought as a Noon play'));
            }
            if ($goods->hasKeyword('Improvement')) {
                throw new UserException(clienttranslate('Improvements attach to deeds, not Dudes'));
            }
            $cost = (int) ($goods->Cost ?? 0);
            if ($cost > $stash) {
                throw new UserException(clienttranslate('You do not have enough Ghost Rock'));
            }
            if ($goods->isUnique() && $this->isUniqueTitleAlreadyInPlay($goods->Title, $goods->Id, $playerId)) {
                throw new UserException(clienttranslate('That Unique goods is already in play'));
            }
            throw new UserException(clienttranslate('You cannot buy that goods'));
        }

        if ($this->getGoodsAttachableDudesForPlayer($playerId) === []) {
            throw new UserException(clienttranslate('You have no unbooted Dude at a location you control'));
        }

        $this->globals->set(Game::BUY_GOODS_CARD_ID, $card_id);
        $this->gamestate->nextState('selectDude');
    }

    /**
     * DT2e 4.2 — pay Ghost Rock and attach the staged goods to an eligible Dude.
     */
    public function actAttachBuyGoods(int $dude_id): void
    {
        $this->checkAction('actAttachBuyGoods');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $goodsId = (int) $this->globals->get(Game::BUY_GOODS_CARD_ID, 0);
        if ($goodsId <= 0) {
            throw new UserException(clienttranslate('Choose a goods from your hand'));
        }
        if ($dude_id <= 0) {
            throw new UserException(clienttranslate('Choose a Dude to attach the goods to'));
        }

        $handLocation = $this->getPlayerHandName($playerId);
        $goods = $this->getCardObjectFromDb($goodsId);
        if (!$goods instanceof Goods || $goods->Location !== $handLocation) {
            throw new UserException(clienttranslate('That goods is not in your hand'));
        }

        $dude = $this->getCardObjectFromDb($dude_id);
        if (!$dude instanceof Dude || (int) $dude->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Dude is not yours'));
        }
        if ($dude->Booted) {
            throw new UserException(clienttranslate('That Dude is booted and cannot attach goods'));
        }
        if (!$this->isValidPlayLocation($dude->Location)) {
            throw new UserException(clienttranslate('That Dude is not in play'));
        }
        if (!$this->playerControlsLocation($playerId, $dude->Location)) {
            throw new UserException(clienttranslate('That Dude is not at a location you control'));
        }

        $stash = (int) $this->getUniqueValueFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );
        if (!$this->canBuyGoods($goods, $playerId, $stash)) {
            if ($goods->hasKeyword('Gadget')) {
                throw new UserException(clienttranslate('Gadgets must be invented, not bought as a Noon play'));
            }
            if ($goods->hasKeyword('Improvement')) {
                throw new UserException(clienttranslate('Improvements attach to deeds, not Dudes'));
            }
            $cost = (int) ($goods->Cost ?? 0);
            if ($cost > $stash) {
                throw new UserException(clienttranslate('You do not have enough Ghost Rock'));
            }
            if ($goods->isUnique() && $this->isUniqueTitleAlreadyInPlay($goods->Title, $goods->Id, $playerId)) {
                throw new UserException(clienttranslate('That Unique goods is already in play'));
            }
            throw new UserException(clienttranslate('You cannot buy that goods'));
        }

        $cost = (int) ($goods->Cost ?? 0);
        $remaining = $stash - $cost;
        $this->DbQuery(
            "UPDATE player SET player_stash = {$remaining} WHERE player_id = {$playerId}"
        );

        $this->attachGoodsToDude($goods, $dude, $playerId, false);

        $props = $goods->getPropertyArray($this);
        $props['attachedToDudeId'] = $dude->Id;
        $props['ownerId'] = $playerId;
        $props['controllerId'] = $playerId;

        $dudeProps = $dude->getPropertyArray($this);
        $dudeProps['ownerId'] = $playerId;
        $dudeProps['controllerId'] = $playerId;

        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $this->getActivePlayerName();

        $influence = $this->getTotalInfluenceForPlayer($playerId);
        $control = $this->getTotalControlForPlayer($playerId);

        $this->notifyAllPlayers(
            'attachGoods',
            clienttranslate('${player_name} buys ${goods_inject_code} for ${dude_inject_code} (pays ${cost} Ghost Rock)'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'goods_inject_code' => $goods->getInjectCode(),
                'dude_inject_code' => $dude->getInjectCode(),
                'goods' => $props,
                'dude' => $dudeProps,
                'dude_id' => $dude->Id,
                'stash' => $remaining,
                'cost' => $cost,
                'influence' => $influence,
                'control' => $control,
            ]
        );

        $this->raiseCardEnteredPlayEvent($goods, $playerId, $goods->Location, 'attachGoods');

        $this->globals->set(Game::BUY_GOODS_CARD_ID, 0);
        $this->advanceHighNoonAfterPlay();
    }

    /**
     * Enter DT2e 4.4 Learn a Spell — only if an affordable learnable spell is in
     * hand and a matching unbooted spellcaster can attach it.
     */
    public function actLearnSpell(): void
    {
        $this->checkAction('actLearnSpell');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $stash = (int) $this->getUniqueValueFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );
        $hasLearnable = false;
        foreach ($this->cards->getCardsInLocation($this->getPlayerHandName($playerId)) as $row) {
            $card = $this->getCardObjectFromDb((int) $row['id']);
            if (
                $card instanceof Spell
                && $this->canLearnSpell($card, $playerId, $stash)
                && $this->getAffordableSpellAttachableDudesForPlayer($playerId, $card, $stash) !== []
            ) {
                $hasLearnable = true;
                break;
            }
        }
        if (!$hasLearnable) {
            throw new UserException(clienttranslate('You have no spell you can learn right now'));
        }

        $this->globals->set(Game::LEARN_SPELL_CARD_ID, 0);
        $this->gamestate->nextState('learnSpell');
    }

    /**
     * DT2e 4.4 — lock in which affordable spell will be learned, then pick a Dude.
     */
    public function actSelectLearnSpell(int $card_id): void
    {
        $this->checkAction('actSelectLearnSpell');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        if ($card_id <= 0) {
            throw new UserException(clienttranslate('Choose a spell from your hand'));
        }

        $handLocation = $this->getPlayerHandName($playerId);
        $spell = $this->getCardObjectFromDb($card_id);
        if (!$spell instanceof Spell || $spell->Location !== $handLocation) {
            throw new UserException(clienttranslate('That spell is not in your hand'));
        }

        $stash = (int) $this->getUniqueValueFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );
        if (!$this->canLearnSpell($spell, $playerId, $stash)) {
            if ($spell->hasKeyword('Totem')) {
                throw new UserException(clienttranslate('Totems are planted at locations, not learned by Dudes'));
            }
            if ($spell->getRequiredSpellcasterSkill() === null) {
                throw new UserException(clienttranslate('That spell cannot be learned as a Noon play'));
            }
            $cost = $spell->getEffectiveCost($this, $playerId);
            if ($cost > $stash) {
                throw new UserException(clienttranslate('You do not have enough Ghost Rock'));
            }
            if ($spell->isUnique() && $this->isUniqueTitleAlreadyInPlay($spell->Title, $spell->Id, $playerId)) {
                throw new UserException(clienttranslate('That Unique spell is already in play'));
            }
            throw new UserException(clienttranslate('You cannot learn that spell'));
        }

        if ($this->getAffordableSpellAttachableDudesForPlayer($playerId, $spell, $stash) === []) {
            throw new UserException(clienttranslate('You have no unbooted spellcaster who can learn that spell'));
        }

        $this->globals->set(Game::LEARN_SPELL_CARD_ID, $card_id);
        $this->gamestate->nextState('selectDude');
    }

    /**
     * DT2e 4.4 — pay Ghost Rock and attach the staged spell to an eligible Dude.
     */
    public function actAttachLearnSpell(int $dude_id): void
    {
        $this->checkAction('actAttachLearnSpell');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $spellId = (int) $this->globals->get(Game::LEARN_SPELL_CARD_ID, 0);
        if ($spellId <= 0) {
            throw new UserException(clienttranslate('Choose a spell from your hand'));
        }
        if ($dude_id <= 0) {
            throw new UserException(clienttranslate('Choose a Dude to learn the spell'));
        }

        $handLocation = $this->getPlayerHandName($playerId);
        $spell = $this->getCardObjectFromDb($spellId);
        if (!$spell instanceof Spell || $spell->Location !== $handLocation) {
            throw new UserException(clienttranslate('That spell is not in your hand'));
        }

        $dude = $this->getCardObjectFromDb($dude_id);
        if (!$dude instanceof Dude || (int) $dude->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Dude is not yours'));
        }
        if ($dude->Booted) {
            throw new UserException(clienttranslate('That Dude is booted and cannot learn a spell'));
        }
        if (!$this->isValidPlayLocation($dude->Location)) {
            throw new UserException(clienttranslate('That Dude is not in play'));
        }
        if (!$this->playerControlsLocation($playerId, $dude->Location)) {
            throw new UserException(clienttranslate('That Dude is not at a location you control'));
        }
        if (!$this->dudeCanAttachSpell($dude, $spell)) {
            throw new UserException(clienttranslate('That Dude cannot learn that type of spell'));
        }

        $stash = (int) $this->getUniqueValueFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );
        if (!$this->canLearnSpell($spell, $playerId, $stash)) {
            if ($spell->hasKeyword('Totem')) {
                throw new UserException(clienttranslate('Totems are planted at locations, not learned by Dudes'));
            }
            $cost = $spell->getEffectiveCost($this, $playerId);
            if ($cost > $stash) {
                throw new UserException(clienttranslate('You do not have enough Ghost Rock'));
            }
            if ($spell->isUnique() && $this->isUniqueTitleAlreadyInPlay($spell->Title, $spell->Id, $playerId)) {
                throw new UserException(clienttranslate('That Unique spell is already in play'));
            }
            throw new UserException(clienttranslate('You cannot learn that spell'));
        }

        // WHY location cost: Mount Moriah (_24120) discounts only at its seat.
        // canLearnSpell uses the cheapest attachable seat; this dude may cost more.
        $cost = $spell->getEffectiveCostAtLocation($this, $playerId, (string) $dude->Location);
        if ($cost > $stash) {
            throw new UserException(clienttranslate('You do not have enough Ghost Rock'));
        }
        $remaining = $stash - $cost;
        $this->DbQuery(
            "UPDATE player SET player_stash = {$remaining} WHERE player_id = {$playerId}"
        );

        $this->attachSpellToDude($spell, $dude, $playerId);

        $props = $spell->getPropertyArray($this);
        $props['attachedToDudeId'] = $dude->Id;
        $props['ownerId'] = $playerId;
        $props['controllerId'] = $playerId;

        $dudeProps = $dude->getPropertyArray($this);
        $dudeProps['ownerId'] = $playerId;
        $dudeProps['controllerId'] = $playerId;

        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $this->getActivePlayerName();

        $influence = $this->getTotalInfluenceForPlayer($playerId);
        $control = $this->getTotalControlForPlayer($playerId);

        $this->notifyAllPlayers(
            'attachSpell',
            clienttranslate('${player_name} has ${dude_inject_code} learn ${spell_inject_code} (pays ${cost} Ghost Rock)'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'spell_inject_code' => $spell->getInjectCode(),
                'dude_inject_code' => $dude->getInjectCode(),
                'spell' => $props,
                'dude' => $dudeProps,
                'dude_id' => $dude->Id,
                'stash' => $remaining,
                'cost' => $cost,
                'influence' => $influence,
                'control' => $control,
            ]
        );

        $this->globals->set(Game::LEARN_SPELL_CARD_ID, 0);
        $this->advanceHighNoonAfterPlay();
    }

    /**
     * Enter DT2e p. 29 Inventing Gadgets — only if an affordable Gadget is in hand
     * AND the player has an unbooted Mad Scientist at a controlled location.
     */
    public function actInventGadget(): void
    {
        $this->checkAction('actInventGadget');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        if ($this->getEligibleMadScientistsForPlayer($playerId, true) === []) {
            throw new UserException(clienttranslate('You need an unbooted Mad Scientist at a location you control'));
        }

        $stash = (int) $this->getUniqueValueFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );
        $hasInventable = false;
        foreach ($this->cards->getCardsInLocation($this->getPlayerHandName($playerId)) as $row) {
            $card = $this->getCardObjectFromDb((int) $row['id']);
            if ($card !== null && $this->canInventGadget($card, $playerId, $stash)) {
                $hasInventable = true;
                break;
            }
        }
        if (!$hasInventable) {
            throw new UserException(clienttranslate('You have no Gadget you can invent'));
        }

        $this->globals->set(Game::INVENT_GADGET_CARD_ID, 0);
        $this->globals->set(Game::INVENT_GADGET_INVENTOR_ID, 0);
        $this->gamestate->nextState('inventGadget');
    }

    /**
     * DT2e p. 29 step 1: stage a Gadget from hand and advance to Mad Scientist selection.
     */
    public function actSelectInventGadget(int $card_id): void
    {
        $this->checkAction('actSelectInventGadget');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }
        if ($card_id <= 0) {
            throw new UserException(clienttranslate('Choose a Gadget from your hand'));
        }

        $handLocation = $this->getPlayerHandName($playerId);
        $gadget = $this->getCardObjectFromDb($card_id);
        if ($gadget === null || $gadget->Location !== $handLocation) {
            throw new UserException(clienttranslate('That Gadget is not in your hand'));
        }
        if (!$gadget->hasKeyword('Gadget')) {
            throw new UserException(clienttranslate('That card is not a Gadget'));
        }

        $stash = (int) $this->getUniqueValueFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );
        if (!$this->canInventGadget($gadget, $playerId, $stash)) {
            if ($gadget instanceof Goods && $gadget->hasKeyword('Improvement')) {
                throw new UserException(clienttranslate('Improvements attach to deeds, not Dudes'));
            }
            $cost = $gadget->getEffectiveCost($this, $playerId);
            if ($cost > $stash) {
                throw new UserException(clienttranslate('You do not have enough Ghost Rock'));
            }
            if ($gadget->isUnique() && $this->isUniqueTitleAlreadyInPlay($gadget->Title, $gadget->Id, $playerId)) {
                throw new UserException(clienttranslate('That Unique Gadget is already in play'));
            }
            throw new UserException(clienttranslate('You cannot invent that Gadget'));
        }

        if ($this->getEligibleMadScientistsForPlayer($playerId, true) === []) {
            throw new UserException(clienttranslate('You need an unbooted Mad Scientist at a location you control'));
        }

        $this->globals->set(Game::INVENT_GADGET_CARD_ID, $card_id);
        $this->globals->set(Game::INVENT_GADGET_INVENTOR_ID, 0);
        $this->gamestate->nextState('selectInventor');
    }

    /**
     * DT2e p. 29 step 2: pay Ghost Rock, boot the chosen Mad Scientist, and make the skill pull.
     */
    public function actConfirmInventGadget(int $dude_id): void
    {
        $this->checkAction('actConfirmInventGadget');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $gadgetId = (int) $this->globals->get(Game::INVENT_GADGET_CARD_ID, 0);
        if ($gadgetId <= 0) {
            throw new UserException(clienttranslate('Choose a Gadget from your hand'));
        }
        if ($dude_id <= 0) {
            throw new UserException(clienttranslate('Choose an unbooted Mad Scientist at a location you control'));
        }

        $handLocation = $this->getPlayerHandName($playerId);
        $gadget = $this->getCardObjectFromDb($gadgetId);
        if ($gadget === null || $gadget->Location !== $handLocation || !$gadget->hasKeyword('Gadget')) {
            throw new UserException(clienttranslate('That Gadget is not in your hand'));
        }

        $eligibleIds = array_map(
            static fn(Dude $d) => $d->Id,
            $this->getEligibleMadScientistsForPlayer($playerId, true)
        );
        if (!in_array($dude_id, $eligibleIds, true)) {
            throw new UserException(clienttranslate('Choose an unbooted Mad Scientist at a location you control'));
        }

        $inventor = $this->getCardObjectFromDb($dude_id);
        if (!$inventor instanceof Dude) {
            throw new UserException(clienttranslate('Choose an unbooted Mad Scientist at a location you control'));
        }

        $stash = (int) $this->getUniqueValueFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );
        if (!$this->canInventGadget($gadget, $playerId, $stash)) {
            throw new UserException(clienttranslate('You cannot invent that Gadget'));
        }

        // DT2e p. 29: Pay Ghost Rock and boot the Mad Scientist BEFORE making the skill pull.
        $cost = $gadget->getEffectiveCost($this, $playerId);
        $remaining = $stash - $cost;
        $this->DbQuery(
            "UPDATE player SET player_stash = {$remaining} WHERE player_id = {$playerId}"
        );

        $this->globals->set(Game::INVENT_GADGET_INVENTOR_ID, $inventor->Id);

        $this->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $inventor->Id, 0, 'inventGadget')
        );
        $this->world->runEvents(true);

        $inventor = $this->getCardObjectFromDb($dude_id);
        if (!$inventor instanceof Dude) {
            throw new UserException(clienttranslate('That Mad Scientist is no longer in play'));
        }

        $difficulty = (int) ($gadget->getKeywordRating('Gadget') ?? 0);
        $pull = $this->startSkillPull($playerId, $inventor, 'Mad Scientist', $difficulty);
        if ($pull instanceof \Bga\Games\doomtown\cards\Joker) {
            $this->gamestate->nextState('joker');
            return;
        }

        $this->finishInventGadget($playerId, $gadget, $inventor, (int) ($pull->Rank ?? 0), false);
    }

    /**
     * DT2e p. 29 step 3 (Joker pull): apply chosen value 1–13 and finish invention.
     */
    public function actChooseInventGadgetJokerValue(int $value): void
    {
        $this->checkAction('actChooseInventGadgetJokerValue');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $this->resolveInventGadgetJokerValueForPlayer($playerId, $value);
    }

    /**
     * Shared Joker resolution for both active player and zombie turns.
     */
    public function resolveInventGadgetJokerValueForPlayer(int $playerId, int $value): void
    {
        if ($value < 1 || $value > 13) {
            throw new UserException(clienttranslate('Choose a value from 1 to 13'));
        }

        $gadgetId = (int) $this->globals->get(Game::INVENT_GADGET_CARD_ID, 0);
        $inventorId = (int) $this->globals->get(Game::INVENT_GADGET_INVENTOR_ID, 0);
        $gadget = $gadgetId > 0 ? $this->getCardObjectFromDb($gadgetId) : null;
        $inventor = $inventorId > 0 ? $this->getCardObjectFromDb($inventorId) : null;
        if ($gadget === null || !$inventor instanceof Dude) {
            $this->globals->set(Game::INVENT_GADGET_CARD_ID, 0);
            $this->globals->set(Game::INVENT_GADGET_INVENTOR_ID, 0);
            $this->advanceHighNoonAfterPlay();
            return;
        }

        $this->finishInventGadget($playerId, $gadget, $inventor, $value, true);
    }

    /**
     * DT2e p. 29 step 4 (in-town Gadget Deed): place on left or right end of street.
     */
    public function actPlaceInventedDeed(string $side): void
    {
        $this->checkAction('actPlaceInventedDeed');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $this->placeInventedDeedForPlayer($playerId, $side);
    }

    /**
     * Shared Deed placement for both active player and zombie turns.
     */
    public function placeInventedDeedForPlayer(int $playerId, string $side): void
    {
        if ($side !== 'left' && $side !== 'right') {
            throw new UserException(clienttranslate('Choose left or right of your Outfit'));
        }

        $gadgetId = (int) $this->globals->get(Game::INVENT_GADGET_CARD_ID, 0);
        $deed = $gadgetId > 0 ? $this->getCardObjectFromDb($gadgetId) : null;
        if (!$deed instanceof Deed) {
            $this->globals->set(Game::INVENT_GADGET_CARD_ID, 0);
            $this->globals->set(Game::INVENT_GADGET_INVENTOR_ID, 0);
            $this->advanceHighNoonAfterPlay();
            return;
        }

        $this->finalizeInventedDeedPlacement($deed, $playerId, $side);
    }

    /**
     * Complete the Mad Scientist skill pull for Inventing Gadgets (DT2e p. 29).
     */
    protected function finishInventGadget(
        int $playerId,
        Card $gadget,
        Dude $inventor,
        int $pullValue,
        bool $announceJoker
    ): void {
        $difficulty = (int) ($gadget->getKeywordRating('Gadget') ?? 0);
        $result = $this->completeSkillPull(
            $playerId,
            $inventor,
            'Mad Scientist',
            $difficulty,
            $pullValue,
            $announceJoker
        );

        if (!$result['success']) {
            $this->discardGadgetFromHandOnFailedInvention($gadget, $playerId);
            $this->globals->set(Game::INVENT_GADGET_CARD_ID, 0);
            $this->globals->set(Game::INVENT_GADGET_INVENTOR_ID, 0);
            $this->advanceHighNoonAfterPlay();
            return;
        }

        $stash = (int) $this->getUniqueValueFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );
        $cost = $gadget->getEffectiveCost($this, $playerId);
        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $this->getPlayerNameById($playerId);

        if ($gadget instanceof Goods) {
            $this->attachGoodsToDude($gadget, $inventor, $playerId, false);
            $props = $gadget->getPropertyArray($this);
            $props['attachedToDudeId'] = $inventor->Id;
            $props['ownerId'] = $playerId;
            $props['controllerId'] = $playerId;

            $inventor = $this->getCardObjectFromDb($inventor->Id) ?? $inventor;
            $dudeProps = $inventor->getPropertyArray($this);
            $dudeProps['ownerId'] = $playerId;
            $dudeProps['controllerId'] = $playerId;

            $this->notifyAllPlayers(
                'attachGoods',
                clienttranslate('${player_name} invents ${goods_inject_code} and attaches it to ${dude_inject_code} (pays ${cost} Ghost Rock)'),
                [
                    'player_id' => $playerId,
                    'player_name' => $playerName,
                    'goods_inject_code' => $gadget->getInjectCode(),
                    'dude_inject_code' => $inventor->getInjectCode(),
                    'goods' => $props,
                    'dude' => $dudeProps,
                    'dude_id' => $inventor->Id,
                    'stash' => $stash,
                    'cost' => $cost,
                    'influence' => $this->getTotalInfluenceForPlayer($playerId),
                    'control' => $this->getTotalControlForPlayer($playerId),
                ]
            );

            $this->raiseCardEnteredPlayEvent($gadget, $playerId, $gadget->Location, 'inventGadget');

            $this->globals->set(Game::INVENT_GADGET_CARD_ID, 0);
            $this->globals->set(Game::INVENT_GADGET_INVENTOR_ID, 0);
            $this->advanceHighNoonAfterPlay();
            return;
        }

        if ($gadget instanceof Dude) {
            $location = $inventor->Location;
            $this->placeInventedDude($gadget, $playerId, $location);
            $props = $gadget->getPropertyArray($this);
            $props['ownerId'] = $playerId;
            $props['controllerId'] = $playerId;

            $locationLabel = $this->getPlayLocationLabel($location, $playerId);

            $this->notifyAllPlayers(
                'recruitDude',
                clienttranslate('${player_name} invents ${dude_inject_code} at ${location_label} (pays ${cost} Ghost Rock)'),
                [
                    'i18n' => ['location_label'],
                    'player_id' => $playerId,
                    'player_name' => $playerName,
                    'dude_inject_code' => $gadget->getInjectCode(),
                    'location_label' => $locationLabel,
                    'dude' => $props,
                    'stash' => $stash,
                    'cost' => $cost,
                    'influence' => $this->getTotalInfluenceForPlayer($playerId),
                    'control' => $this->getTotalControlForPlayer($playerId),
                ]
            );

            $this->globals->set(Game::INVENT_GADGET_CARD_ID, 0);
            $this->globals->set(Game::INVENT_GADGET_INVENTOR_ID, 0);
            $this->advanceHighNoonAfterPlay();
            return;
        }

        if ($gadget instanceof Deed) {
            if ($gadget->hasKeyword('Out of Town')) {
                $this->finalizeInventedDeedPlacement($gadget, $playerId, 'outOfTown');
                return;
            }
            $this->gamestate->nextState('placeDeed');
            return;
        }

        $this->globals->set(Game::INVENT_GADGET_CARD_ID, 0);
        $this->globals->set(Game::INVENT_GADGET_INVENTOR_ID, 0);
        $this->advanceHighNoonAfterPlay();
    }

    /**
     * Place an invented Gadget Deed into play and notify all players.
     */
    protected function finalizeInventedDeedPlacement(Deed $deed, int $playerId, string $side): void
    {
        $this->placeBuiltDeed($deed, $playerId, $side);
        $deed = $this->getCardObjectFromDb($deed->Id) ?? $deed;

        $props = $deed->getPropertyArray($this);
        $props['streetSide'] = $side;
        $props['ownerId'] = $playerId;
        $props['controllerId'] = $playerId;

        $stash = (int) $this->getUniqueValueFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );
        $cost = $deed->getEffectiveCost($this, $playerId);
        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $this->getPlayerNameById($playerId);
        $controlGained = (int) $deed->ModifiedControl;
        $control = $this->getTotalControlForPlayer($playerId);

        if ($side === 'outOfTown') {
            $message = clienttranslate('${player_name} invents ${deed_inject_code} Out of Town (pays ${cost} Ghost Rock, +${control_gained} Control, Control: ${control})');
            $sideLabel = clienttranslate('Out of Town');
        } else {
            $message = clienttranslate('${player_name} invents ${deed_inject_code} to the ${side} of their Outfit (pays ${cost} Ghost Rock, +${control_gained} Control, Control: ${control})');
            $sideLabel = $side === 'left' ? clienttranslate('left') : clienttranslate('right');
        }

        $this->notifyAllPlayers(
            'playDeed',
            $message,
            [
                'i18n' => ['side'],
                'player_id' => $playerId,
                'player_name' => $playerName,
                'deed_inject_code' => $deed->getInjectCode(),
                'side' => $sideLabel,
                'deed' => $props,
                'stash' => $stash,
                'cost' => $cost,
                'control_gained' => $controlGained,
                'control' => $control,
            ]
        );

        $this->globals->set(Game::INVENT_GADGET_CARD_ID, 0);
        $this->globals->set(Game::INVENT_GADGET_INVENTOR_ID, 0);
        $this->advanceHighNoonAfterPlay();
    }

    /**
     * DT2e 4.1 — pay Ghost Rock and put the chosen Dude into play at home, unbooted.
     */
    public function actSelectRecruitDude(int $card_id): void
    {
        $this->checkAction('actSelectRecruitDude');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        if ($card_id <= 0) {
            throw new UserException(clienttranslate('Choose a Dude from your hand'));
        }

        $handLocation = $this->getPlayerHandName($playerId);
        $dude = $this->getCardObjectFromDb($card_id);
        if (!$dude instanceof Dude || $dude->Location !== $handLocation) {
            throw new UserException(clienttranslate('That Dude is not in your hand'));
        }

        $stash = (int) $this->getUniqueValueFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );
        if (!$this->canRecruitDude($dude, $playerId, $stash)) {
            if ($dude->hasKeyword('Gadget')) {
                throw new UserException(clienttranslate('Gadgets must be invented, not recruited as a Noon play'));
            }
            $cost = $dude->getEffectiveCost($this, $playerId);
            if ($cost > $stash) {
                throw new UserException(clienttranslate('You do not have enough Ghost Rock'));
            }
            if ($dude->isUnique() && $this->isUniqueTitleAlreadyInPlay($dude->Title, $dude->Id, $playerId)) {
                throw new UserException(clienttranslate('That Unique Dude is already in play'));
            }
            throw new UserException(clienttranslate('You cannot recruit that Dude'));
        }

        // WHY: effective (not printed) cost — e.g. Jessica Patchett's wanted-dude discount.
        $cost = $dude->getEffectiveCost($this, $playerId);
        $remaining = $stash - $cost;
        $this->DbQuery(
            "UPDATE player SET player_stash = {$remaining} WHERE player_id = {$playerId}"
        );

        // DT2e 4.1 — recruits enter play at home, unbooted.
        $this->placeRecruitedDude($dude, $playerId);

        $props = $dude->getPropertyArray($this);
        $props['ownerId'] = $playerId;
        $props['controllerId'] = $playerId;

        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $this->getActivePlayerName();

        $influence = $this->getTotalInfluenceForPlayer($playerId);
        $control = $this->getTotalControlForPlayer($playerId);

        $this->notifyAllPlayers(
            'recruitDude',
            clienttranslate('${player_name} recruits ${dude_inject_code} at home (pays ${cost} Ghost Rock)'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'dude_inject_code' => $dude->getInjectCode(),
                'dude' => $props,
                'stash' => $remaining,
                'cost' => $cost,
                'influence' => $influence,
                'control' => $control,
            ]
        );

        $this->advanceHighNoonAfterPlay();
    }

    /**
     * Enter DT2e 4.6 Move Your Dude — only if an unbooted controlled Dude is in play.
     */
    public function actMoveDude(): void
    {
        $this->checkAction('actMoveDude');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        if ($this->getMovableDudesForPlayer($playerId) === []) {
            throw new UserException(clienttranslate('You have no unbooted Dude to move'));
        }

        $this->globals->set(Game::MOVE_DUDE_CARD_ID, 0);
        $this->gamestate->nextState('moveDude');
    }

    /**
     * Enter DT2e 4.3 Trade Goods — only if two+ Dudes at a controlled location
     * can exchange at least one tradable goods.
     */
    public function actTradeGoods(): void
    {
        $this->checkAction('actTradeGoods');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        if (!$this->playerCanTradeGoods($playerId)) {
            throw new UserException(clienttranslate('You have no Dudes that can trade goods'));
        }

        $this->clearTradeGoodsStaging();
        $this->gamestate->nextState('tradeGoods');
    }

    /**
     * DT2e 4.3 — lock a controlled location; all your Dudes there may trade.
     */
    public function actSelectTradeLocation(string $location): void
    {
        $this->checkAction('actSelectTradeLocation');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $location = trim($location);
        if ($location === '' || !$this->isValidPlayLocation($location)) {
            throw new UserException(clienttranslate('Choose a location to trade goods'));
        }
        if (!$this->playerControlsLocation($playerId, $location)) {
            throw new UserException(clienttranslate('That location is not under your control'));
        }
        if (!$this->canTradeGoodsAtLocation($location, $playerId)) {
            throw new UserException(clienttranslate('You cannot trade goods at that location'));
        }

        $this->globals->set(Game::TRADE_LOCATION, $location);
        $this->globals->set(Game::TRADE_MOVES_THIS_PLAY, 0);
        $this->gamestate->nextState('moveGoods');
    }

    /**
     * DT2e 4.3 — move one goods to another of your Dudes at the locked location.
     * Stays in the move-goods state so any number may be moved; Done ends the play.
     * Receiver must be unbooted; giver may be booted; goods may be booted.
     * Each goods may only move once this turn via Trade Goods.
     */
    public function actTradeMoveGoods(int $goods_id, int $to_dude_id): void
    {
        $this->checkAction('actTradeMoveGoods');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $location = (string) $this->globals->get(Game::TRADE_LOCATION, '');
        if ($location === '' || !$this->playerControlsLocation($playerId, $location)) {
            throw new UserException(clienttranslate('Choose a location to trade goods'));
        }
        if ($goods_id <= 0) {
            throw new UserException(clienttranslate('Choose a goods to trade'));
        }
        if ($to_dude_id <= 0) {
            throw new UserException(clienttranslate('Choose a Dude to receive the goods'));
        }

        $toDude = $this->getCardObjectFromDb($to_dude_id);
        if (!$toDude instanceof Dude || (int) $toDude->ControllerId !== $playerId
            || $toDude->Location !== $location) {
            throw new UserException(clienttranslate('That Dude cannot receive traded goods'));
        }
        if (!$this->canReceiveTradedGoods($toDude, $playerId)) {
            throw new UserException(clienttranslate('That Dude is booted and cannot attach goods'));
        }

        if (in_array($goods_id, $this->getTradedGoodsThisTurn(), true)) {
            throw new UserException(clienttranslate('That goods was already traded this turn'));
        }

        $goods = $this->getCardObjectFromDb($goods_id);
        if (!$goods instanceof Goods) {
            throw new UserException(clienttranslate('That goods is not on the other Dude'));
        }
        if (!$goods->canBeTraded()) {
            throw new UserException(clienttranslate('That goods cannot be traded'));
        }
        if ($goods->hasKeyword('Improvement')) {
            throw new UserException(clienttranslate('Improvements attach to deeds, not Dudes'));
        }

        $fromDudeId = $this->parseDudeIdFromAttachmentLocation($goods->Location);
        if ($fromDudeId === null || $fromDudeId === $to_dude_id) {
            throw new UserException(clienttranslate('That goods is not on the other Dude'));
        }
        $fromDude = $this->getCardObjectFromDb($fromDudeId);
        if (!$fromDude instanceof Dude || (int) $fromDude->ControllerId !== $playerId
            || $fromDude->Location !== $location) {
            throw new UserException(clienttranslate('That goods is not on the other Dude'));
        }

        $legal = false;
        foreach ($this->getMovableTradeTransfersAtLocation($location, $playerId) as $transfer) {
            if ((int) $transfer['goodsId'] === $goods_id
                && (int) $transfer['toDudeId'] === $to_dude_id) {
                $legal = true;
                break;
            }
        }
        if (!$legal) {
            throw new UserException(clienttranslate('Those Dudes cannot trade goods'));
        }

        $this->moveAttachedGoodsToDude($goods, $toDude, $playerId);
        $this->markGoodsTradedThisTurn($goods->Id);
        $moves = (int) $this->globals->get(Game::TRADE_MOVES_THIS_PLAY, 0) + 1;
        $this->globals->set(Game::TRADE_MOVES_THIS_PLAY, $moves);

        // WHY: moveAttachedGoodsToDude refreshes Modified* on both; re-read for notify.
        $fromDude = $this->getCardObjectFromDb($fromDude->Id);
        $toDude = $this->getCardObjectFromDb($toDude->Id);
        if (!$fromDude instanceof Dude || !$toDude instanceof Dude) {
            throw new UserException(clienttranslate('Those Dudes cannot trade goods'));
        }

        $props = $goods->getPropertyArray($this);
        $props['attachedToDudeId'] = $toDude->Id;
        $props['ownerId'] = $playerId;
        $props['controllerId'] = $playerId;

        $fromDudeProps = $fromDude->getPropertyArray($this);
        $fromDudeProps['ownerId'] = (int) $fromDude->OwnerId;
        $fromDudeProps['controllerId'] = (int) $fromDude->ControllerId;
        $toDudeProps = $toDude->getPropertyArray($this);
        $toDudeProps['ownerId'] = (int) $toDude->OwnerId;
        $toDudeProps['controllerId'] = (int) $toDude->ControllerId;

        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $this->getActivePlayerName();

        $influence = $this->getTotalInfluenceForPlayer($playerId);
        $control = $this->getTotalControlForPlayer($playerId);

        $this->notifyAllPlayers(
            'tradeGoods',
            clienttranslate('${player_name} trades ${goods_inject_code} from ${from_dude_inject_code} to ${to_dude_inject_code}'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'goods_inject_code' => $goods->getInjectCode(),
                'from_dude_inject_code' => $fromDude->getInjectCode(),
                'to_dude_inject_code' => $toDude->getInjectCode(),
                'goods' => $props,
                'from_dude' => $fromDudeProps,
                'to_dude' => $toDudeProps,
                'dude' => $toDudeProps,
                'from_dude_id' => $fromDude->Id,
                'to_dude_id' => $toDude->Id,
                'dude_id' => $toDude->Id,
                'influence' => $influence,
                'control' => $control,
            ]
        );

        // WHY: DT2e 4.3 allows any number of moves in one Noon play. Stay until Done,
        // or auto-finish when nothing legal remains (saves a useless Done click).
        if ($this->getMovableTradeTransfersAtLocation($location, $playerId) === []) {
            $this->clearTradeGoodsStaging();
            $this->advanceHighNoonAfterPlay();

            return;
        }

        $this->gamestate->nextState('continue');
    }

    /**
     * DT2e 4.3 — finish the Trade Goods Noon play after at least one move.
     */
    public function actDoneTradeGoods(): void
    {
        $this->checkAction('actDoneTradeGoods');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        if ((int) $this->globals->get(Game::TRADE_MOVES_THIS_PLAY, 0) <= 0) {
            throw new UserException(clienttranslate('Trade at least one goods before finishing'));
        }

        $this->clearTradeGoodsStaging();
        $this->advanceHighNoonAfterPlay();
    }

    /**
     * Clear staged Trade Goods picks for the current play (not turn-traded list).
     */
    protected function clearTradeGoodsStaging(): void
    {
        $this->globals->set(Game::TRADE_DUDE_A_ID, 0);
        $this->globals->set(Game::TRADE_LOCATION, '');
        $this->globals->set(Game::TRADE_MOVES_THIS_PLAY, 0);
    }

    /**
     * DT2e 4.6 — lock in which unbooted Dude will move, then pick a destination.
     */
    public function actSelectMoveDude(int $card_id): void
    {
        $this->checkAction('actSelectMoveDude');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        if ($card_id <= 0) {
            throw new UserException(clienttranslate('Choose a Dude to move'));
        }

        $dude = $this->getCardObjectFromDb($card_id);
        if (!$dude instanceof Dude || (int) $dude->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Dude is not yours to move'));
        }
        if ($dude->Booted) {
            throw new UserException(clienttranslate('That Dude is booted and cannot move'));
        }
        if (!$this->isValidPlayLocation($dude->Location)) {
            throw new UserException(clienttranslate('That Dude is not in play'));
        }

        $this->globals->set(Game::MOVE_DUDE_CARD_ID, $card_id);
        $this->gamestate->nextState('destination');
    }

    /**
     * DT2e 4.6 — boot if required, then move the selected Dude to the destination.
     * Boot is a cost: the Dude boots first, then arrives booted. Home→adjacent and
     * Town Square→adjacent (except own home) move without booting.
     */
    public function actSelectMoveDestination(string $location): void
    {
        $this->checkAction('actSelectMoveDestination');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $location = trim($location);
        $dudeId = (int) $this->globals->get(Game::MOVE_DUDE_CARD_ID, 0);
        if ($dudeId <= 0) {
            throw new UserException(clienttranslate('Choose a Dude to move'));
        }

        $dude = $this->getCardObjectFromDb($dudeId);
        if (!$dude instanceof Dude || (int) $dude->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Dude is not yours to move'));
        }
        if ($dude->Booted) {
            throw new UserException(clienttranslate('That Dude is booted and cannot move'));
        }

        $from = $dude->Location;
        if ($location === '' || $location === $from || !$this->isValidPlayLocation($location)) {
            throw new UserException(clienttranslate('Choose a valid destination'));
        }

        $willBoot = $this->doesNoonMoveBoot($from, $location, $playerId);
        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $this->getActivePlayerName();

        // WHY: Boot is the cost of the Noon move — apply before leaving the origin.
        if ($willBoot) {
            // WHY persistDudeBooted: Hustings (_24110) lifts when this Dude boots at home.
            $this->persistDudeBooted($dude, true);
            $this->notifyAllPlayers(
                'cardBooted',
                clienttranslate('${player_name} boots ${card_inject_code}'),
                [
                    'player_id' => $playerId,
                    'player_name' => $playerName,
                    'card_id' => $dude->Id,
                    'card_inject_code' => $dude->getInjectCode(),
                ]
            );
        }

        $locationArg = $this->parseDeedIdFromLocation($location) ?? $playerId;
        $this->moveCard($dude->Id, $location, $locationArg, $dude);

        $props = $dude->getPropertyArray($this);
        $deedId = $this->parseDeedIdFromLocation($location);
        if ($deedId !== null) {
            $props['deedId'] = $deedId;
        }

        // Deed destinations use inject badges; Town Square / home stay translated labels.
        $destination = $this->getPlayLocationLabel($location, $playerId);
        $args = [
            'player_id' => $playerId,
            'player_name' => $playerName,
            'card_id' => $dude->Id,
            'card_inject_code' => $dude->getInjectCode(),
            'destination' => $destination,
            'from_location' => $from,
            'to_location' => $location,
            'booted' => $dude->Booted,
            'dude' => $props,
        ];
        if ($deedId !== null) {
            $destDeed = $this->getCardObjectFromDb($deedId);
            if ($destDeed instanceof Deed) {
                $args['destination'] = $destDeed->getInjectCode();
            } else {
                $args['i18n'] = ['destination'];
            }
        } else {
            $args['i18n'] = ['destination'];
        }

        $this->notifyAllPlayers(
            'moveDude',
            clienttranslate('${player_name} moves ${card_inject_code} to ${destination}'),
            $args
        );

        // WHY: DT2e — after dudes move to or from deeds, recheck deed control.
        $this->refreshDeedControlAfterMove($from, $location);

        $this->globals->set(Game::MOVE_DUDE_CARD_ID, 0);
        $this->advanceHighNoonAfterPlay();
    }

    /**
     * DT2e 4.5 — after the player picks a deed and a board side (or Confirm for
     * Out of Town): verify they can afford it, debit Stash, move the deed from
     * the play hand into the chosen street / Out-of-Town area, then notify.
     *
     * @param string $side left|right|outOfTown (Out of Town may also send '')
     */
    public function actBuildDeed(int $card_id, string $side = ''): void
    {
        $this->checkAction('actBuildDeed');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        if ($card_id <= 0) {
            throw new UserException(clienttranslate('Choose a deed from your hand'));
        }

        $handLocation = $this->getPlayerHandName($playerId);
        $deed = $this->getCardObjectFromDb($card_id);
        if (!$deed instanceof Deed || $deed->Location !== $handLocation) {
            throw new UserException(clienttranslate('That deed is not in your hand'));
        }

        $side = strtolower(trim($side));
        // WHY: OoT deeds are never adjacent to the street — force Out-of-Town area.
        if ($deed->hasKeyword('Out of Town')) {
            $side = 'outOfTown';
        } elseif ($side !== 'left' && $side !== 'right') {
            throw new UserException(clienttranslate('Choose left or right of your Outfit'));
        }

        $stash = (int) $this->getUniqueValueFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );
        // Affordability (+ Unique / Gadget) check before any board mutation.
        if (!$this->canBuildDeed($deed, $playerId, $stash)) {
            if ($deed->hasKeyword('Gadget')) {
                throw new UserException(clienttranslate('Gadgets must be invented, not built as a Noon play'));
            }
            $cost = $deed->getEffectiveCost($this, $playerId);
            if ($cost > $stash) {
                throw new UserException(clienttranslate('You do not have enough Ghost Rock'));
            }
            if ($deed->isUnique() && $this->isUniqueTitleAlreadyInPlay($deed->Title, $deed->Id, $playerId)) {
                throw new UserException(clienttranslate('That Unique deed is already in play'));
            }
            throw new UserException(clienttranslate('You cannot build that deed'));
        }

        $cost = $deed->getEffectiveCost($this, $playerId);
        // WHY before placeBuiltDeed: capture the cost-increase sources as they were when paid.
        $costIncreaseSources = $deed->getCostIncreaseSources($this, $playerId);
        $remaining = $stash - $cost;
        $this->DbQuery(
            "UPDATE player SET player_stash = {$remaining} WHERE player_id = {$playerId}"
        );

        // Leave Hand-{id} and enter StreetLeft / StreetRight / OutOfTown.
        // placeBuiltDeed refreshes continuous deed CP (Cattle Market Ranch edge).
        $this->placeBuiltDeed($deed, $playerId, $side);
        $deed = $this->getCardObjectFromDb($deed->Id);
        if (!$deed instanceof Deed) {
            throw new UserException(clienttranslate('That deed could not be built'));
        }

        $props = $deed->getPropertyArray($this);
        $props['streetSide'] = $side;
        $props['ownerId'] = $playerId;
        $props['controllerId'] = $playerId;

        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $this->getActivePlayerName();

        // WHY ModifiedControl: ability CP (another Ranch) must count in the build log.
        $controlGained = (int) $deed->ModifiedControl;
        $control = $this->getTotalControlForPlayer($playerId);

        $notifyArgs = [
            'i18n' => ['side'],
            'player_id' => $playerId,
            'player_name' => $playerName,
            'deed_inject_code' => $deed->getInjectCode(),
            'deed' => $props,
            'stash' => $remaining,
            'cost' => $cost,
            'control_gained' => $controlGained,
            'control' => $control,
        ];

        $costIncreaseTotal = 0;
        $sourceInjects = [];
        foreach ($costIncreaseSources as $entry) {
            $costIncreaseTotal += (int) $entry['amount'];
            $sourceInjects[] = $entry['source']->getInjectCode();
        }

        if ($side === 'outOfTown') {
            $sideLabel = clienttranslate('Out of Town');
            if ($costIncreaseTotal > 0) {
                $message = clienttranslate('${player_name} builds ${deed_inject_code} Out of Town (pays ${cost} Ghost Rock, +${cost_increase} from ${cost_source_inject_code}, +${control_gained} Control, Control: ${control})');
                $notifyArgs['cost_increase'] = $costIncreaseTotal;
                $notifyArgs['cost_source_inject_code'] = implode(', ', $sourceInjects);
            } else {
                $message = clienttranslate('${player_name} builds ${deed_inject_code} Out of Town (pays ${cost} Ghost Rock, +${control_gained} Control, Control: ${control})');
            }
        } else {
            $sideLabel = $side === 'left' ? clienttranslate('left') : clienttranslate('right');
            if ($costIncreaseTotal > 0) {
                $message = clienttranslate('${player_name} builds ${deed_inject_code} to the ${side} of their Outfit (pays ${cost} Ghost Rock, +${cost_increase} from ${cost_source_inject_code}, +${control_gained} Control, Control: ${control})');
                $notifyArgs['cost_increase'] = $costIncreaseTotal;
                $notifyArgs['cost_source_inject_code'] = implode(', ', $sourceInjects);
            } else {
                $message = clienttranslate('${player_name} builds ${deed_inject_code} to the ${side} of their Outfit (pays ${cost} Ghost Rock, +${control_gained} Control, Control: ${control})');
            }
        }
        $notifyArgs['side'] = $sideLabel;

        // Public log + board sync — streets are visible to every player.
        $this->notifyAllPlayers(
            'playDeed',
            $message,
            $notifyArgs
        );

        $this->advanceHighNoonAfterPlay();
    }

    /**
     * Pass on High Noon. Sequential passes from every player end the phase.
     */
    public function actHighNoonPass(): void
    {
        $this->checkAction('actHighNoonPass');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $this->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} passes'),
            [
                'player_id' => $playerId,
                'player_name' => $this->getActivePlayerName(),
            ]
        );

        $this->advanceHighNoonAfterPass();
    }

    /**
     * Whether $deed in hand can be built by $playerId with the given stash.
     */
    public function canBuildDeed(Deed $deed, int $playerId, int $stash): bool
    {
        if ($deed->hasKeyword('Gadget')) {
            return false;
        }
        $cost = $deed->getEffectiveCost($this, $playerId);
        if ($cost > $stash) {
            return false;
        }
        if ($deed->isUnique() && $this->isUniqueTitleAlreadyInPlay($deed->Title, $deed->Id, $playerId)) {
            return false;
        }

        return true;
    }

    /**
     * Whether $goods in hand can be bought as a Noon play with the given stash.
     * Gadgets must be invented; Improvements attach to deeds.
     */
    public function canBuyGoods(Goods $goods, int $playerId, int $stash): bool
    {
        if ($goods->hasKeyword('Gadget')) {
            return false;
        }
        if ($goods->hasKeyword('Improvement')) {
            return false;
        }
        $cost = (int) ($goods->Cost ?? 0);
        if ($cost > $stash) {
            return false;
        }
        if ($goods->isUnique() && $this->isUniqueTitleAlreadyInPlay($goods->Title, $goods->Id, $playerId)) {
            return false;
        }

        return true;
    }

    /**
     * Whether $spell in hand can be learned as a Noon play with the given stash.
     * Totems are planted at locations; other non-Hex/Miracle/Spirit spells are excluded.
     * Caller still must verify a matching spellcaster Dude is available.
     */
    public function canLearnSpell(Spell $spell, int $playerId, int $stash): bool
    {
        if ($spell->getRequiredSpellcasterSkill() === null) {
            return false;
        }
        // WHY getEffectiveCost: cheapest legal seat (Mount Moriah _24120), not printed Cost.
        $cost = $spell->getEffectiveCost($this, $playerId);
        if ($cost > $stash) {
            return false;
        }
        if ($spell->isUnique() && $this->isUniqueTitleAlreadyInPlay($spell->Title, $spell->Id, $playerId)) {
            return false;
        }

        return true;
    }

    /**
     * Whether $dude in hand can be recruited as a Noon play with the given stash.
     * Gadgets must be invented (DT2e inventing rules), not recruited.
     */
    public function canRecruitDude(Dude $dude, int $playerId, int $stash): bool
    {
        if ($dude->hasKeyword('Gadget')) {
            return false;
        }
        $cost = $dude->getEffectiveCost($this, $playerId);
        if ($cost > $stash) {
            return false;
        }
        if ($dude->isUnique() && $this->isUniqueTitleAlreadyInPlay($dude->Title, $dude->Id, $playerId)) {
            return false;
        }

        return true;
    }

    /**
     * Whether $card in hand can be invented as a normal Noon play (DT2e p. 29).
     * Caller still must verify an unbooted Mad Scientist at a controlled location is available.
     */
    public function canInventGadget(Card $card, int $playerId, int $stash): bool
    {
        if (!$card->hasKeyword('Gadget')) {
            return false;
        }
        if (!($card instanceof Goods || $card instanceof Dude || $card instanceof Deed)) {
            return false;
        }
        if ($card instanceof Goods && $card->hasKeyword('Improvement')) {
            return false;
        }
        $cost = $card->getEffectiveCost($this, $playerId);
        if ($cost > $stash) {
            return false;
        }
        if ($card->isUnique() && $this->isUniqueTitleAlreadyInPlay($card->Title, $card->Id, $playerId)) {
            return false;
        }

        return true;
    }

    /**
     * Discard a Gadget from hand after a failed invention skill pull (DT2e p. 29).
     */
    public function discardGadgetFromHandOnFailedInvention(Card $gadget, int $playerId): void
    {
        $ownerId = $gadget->OwnerId > 0 ? $gadget->OwnerId : $playerId;
        $discardPile = $this->getPlayerDiscardName($ownerId);
        $this->moveCard($gadget->Id, $discardPile, $ownerId, $gadget);
        $gadget->resetCard();
        $gadget->Location = $discardPile;
        $gadget->IsUpdated = true;
        $this->updateCardObjectInDb($gadget);
        $this->world->addCardToWorld($gadget);

        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $this->getPlayerNameById($playerId);

        $this->notifyAllPlayers(
            'cardDiscardedFromHand',
            clienttranslate('${player_name} fails to invent ${card_inject_code} and discards it'),
            [
                'player_id' => $ownerId,
                'player_name' => $playerName,
                'card_id' => $gadget->Id,
                'card_inject_code' => $gadget->getInjectCode(),
                'card' => $gadget->getPropertyArray($this),
                'discard' => $this->getCardPropertiesInPlayerDiscard($ownerId),
            ]
        );
    }

    /**
     * Move a paid-for goods from hand onto a Dude (location Dude-{id}), unbooted.
     * Applies printed goods bullet / influence / control bonuses to Modified*.
     */
    public function attachGoodsToDude(Goods $goods, Dude $dude, int $playerId, bool $emitEnteredPlay = true): void
    {
        $location = $this->getDudeAttachmentLocationName($dude->Id);
        $order = (int) $this->cards->countCardsInLocation($location) + 1;
        $goods->OwnerId = $playerId;
        $goods->ControllerId = $playerId;
        $goods->Booted = false;
        $this->moveCard($goods->Id, $location, $order, $goods);
        $this->updateCardObjectInDb($goods);
        // WHY goods Id as source: InfluenceChanged / future reacts credit the attached card.
        $this->refreshDudeAttachmentBonuses($dude, $goods->Id);
        // WHY: an attached non-Melee Weapon can shut off Bowie Knife on other dudes.
        $this->refreshConditionalGoodsAttachmentBonuses($goods->Id);
        // WHY: Long Strides Ranch (_24117) gains +2 production at 2+ controlled Horses.
        $this->refreshAllDeedAbilityProduction($goods->Id);
        if ($emitEnteredPlay) {
            $this->raiseCardEnteredPlayEvent($goods, $playerId, $location, 'attachGoods');
        }
    }

    /**
     * Raise and drain EventCardEnteredPlay for a card that just entered play.
     * WHY separate helper: callers that emit an attach/play notify first pass
     * $emitEnteredPlay = false to attachGoodsToDude and call this right after so
     * "After this card enters play" logs appear after the equip/play log.
     */
    public function raiseCardEnteredPlayEvent(Card $card, int $playerId, string $location = '', string $reason = ''): void
    {
        if (!isset($this->world)) {
            return;
        }
        $this->world->buildWorld();
        $this->world->addCardToWorld($card);
        $this->world->queueEvent(EventFactory::createCardEnteredPlayEvent(
            $playerId,
            $card->Id,
            $location !== '' ? $location : $card->Location,
            $reason
        ));
        $this->world->runEvents(true);
    }

    /**
     * Move a paid-for spell from hand onto a Dude (location Dude-{id}), unbooted.
     * Spells do not print goods-style bullet bonuses; stack shares Dude-{id} with goods.
     */
    protected function attachSpellToDude(Spell $spell, Dude $dude, int $playerId): void
    {
        $location = $this->getDudeAttachmentLocationName($dude->Id);
        $order = (int) $this->cards->countCardsInLocation($location) + 1;
        $spell->OwnerId = $playerId;
        $spell->ControllerId = $playerId;
        $spell->Booted = false;
        $this->moveCard($spell->Id, $location, $order, $spell);
        $this->updateCardObjectInDb($spell);
    }

    /**
     * Move a paid-for Dude from hand into play at the player's home, unbooted.
     */
    protected function placeRecruitedDude(Dude $dude, int $playerId): void
    {
        $this->placeInventedDude($dude, $playerId, $this->getPlayerHomeName($playerId));
    }

    /**
     * Move a newly invented (or recruited) Dude from hand into play at $location, unbooted.
     */
    protected function placeInventedDude(Dude $dude, int $playerId, string $location): void
    {
        $order = (int) $this->cards->countCardsInLocation($location) + 1;
        $dude->OwnerId = $playerId;
        $dude->ControllerId = $playerId;
        $dude->Booted = false;
        $this->moveCard($dude->Id, $location, $order, $dude);
        $this->updateCardObjectInDb($dude);
    }

    /**
     * DT2e Unique: another copy of the same title already in play for $ownerId,
     * or in $ownerId's Boot Hill (DT2e rulebook § Unique & Non-Unique).
     * When $ownerId is 0, checks across all players (legacy fallback).
     */
    public function isUniqueTitleAlreadyInPlay(string $title, int $excludeCardId = 0, int $ownerId = 0): bool
    {
        $players = $this->loadPlayersBasicInfos();
        $locations = [Game::LOCATION_TOWN_SQUARE];
        foreach (array_keys($players) as $playerId) {
            $playerId = (int) $playerId;
            $locations[] = $this->getPlayerHomeName($playerId);
            $locations[] = $this->getPlayerStreetLeftName($playerId);
            $locations[] = $this->getPlayerStreetRightName($playerId);
            $locations[] = $this->getPlayerOutOfTownName($playerId);
        }
        foreach ($this->getAllInPlayDeeds() as $deed) {
            $locations[] = $this->getDeedLocationName($deed->Id);
        }
        // WHY: Unique goods/spells live under Dude-{id}, not street/home seats.
        foreach ($this->getAllInPlayDudes() as $dude) {
            $locations[] = $this->getDudeAttachmentLocationName($dude->Id);
        }
        // WHY: DT2e Unique also forbids putting a copy into play if you have one in your Boot Hill.
        if ($ownerId > 0) {
            $locations[] = $this->getPlayerBootHillName($ownerId);
        }

        foreach ($locations as $location) {
            foreach ($this->cards->getCardsInLocation($location) as $row) {
                $cardId = (int) $row['id'];
                if ($cardId === $excludeCardId) {
                    continue;
                }
                $card = $this->getCardObjectFromDb($cardId);
                if ($card->Title !== $title || !$card->isUnique()) {
                    continue;
                }
                if ($ownerId > 0) {
                    $cardOwnerId = $card->OwnerId > 0 ? (int) $card->OwnerId : (int) $card->ControllerId;
                    if ($cardOwnerId !== $ownerId) {
                        continue;
                    }
                }
                return true;
            }
        }

        return false;
    }

    /**
     * Next monotonic street order (1 = innermost next to Outfit, higher = farther out).
     * Uses max(location_arg) + 1 so discarding an inner deed never collides with an
     * existing outer deed's order.
     */
    protected function getNextStreetOrder(string $location): int
    {
        $max = 0;
        foreach ($this->cards->getCardsInLocation($location) as $row) {
            $arg = (int) ($row['location_arg'] ?? 0);
            if ($arg > $max) {
                $max = $arg;
            }
        }

        return $max + 1;
    }

    /**
     * Move a paid-for deed into play on the chosen street end / Out of Town.
     */
    protected function placeBuiltDeed(Deed $deed, int $playerId, string $side): void
    {
        if ($side === 'outOfTown') {
            $location = $this->getPlayerOutOfTownName($playerId);
        } elseif ($side === 'left') {
            $location = $this->getPlayerStreetLeftName($playerId);
        } else {
            $location = $this->getPlayerStreetRightName($playerId);
        }

        $order = $this->getNextStreetOrder($location);
        $deed->OwnerId = $playerId;
        $deed->ControllerId = $playerId;
        $this->moveCard($deed->Id, $location, $order, $deed);
        $this->updateCardObjectInDb($deed);
        // WHY: Cattle Market (_24122) continuous CP needs Ranch-count edges when any
        // deed enters play. Skip notify on the new deed — playDeed owns that log line.
        $this->refreshAllDeedAbilityControl($deed->Id, $deed->Id);
        $this->refreshAllDeedAbilityProduction($deed->Id, $deed->Id);
        $this->notifyAllPlayersHandCostsChanged();
        // WHY: Hustings (_24110) −1 influence starts when the deed enters play.
        $this->refreshAllInPlayDudeAttachmentBonuses($deed->Id);
    }

    /**
     * If a React window is queued, jump to the mid-play events hub.
     * WHY jumpToState: play GameStates do not carry a reactEvents transition.
     *
     * @return bool true when the caller must stop and wait for the React window
     */
    public function openPendingReactWindow(string $resume): bool
    {
        if (!$this->world->hasQueuedReactionTransition()) {
            return false;
        }

        $this->globals->set(Game::REACT_RESUME, $resume);
        $this->gamestate->jumpToState(States::PLAY_REACT_EVENTS);

        return true;
    }

    /** After a successful Noon play: clear pass streak and advance. */
    public function advanceHighNoonAfterPlay(bool $fromReactResume = false): void
    {
        if ($this->openPendingReactWindow(Game::REACT_RESUME_HIGH_NOON_AFTER_PLAY)) {
            return;
        }

        // WHY: 7s5s stNextPlayer banks clock for the player who just finished a major
        // action before handing off — Doomtown has no stNextPlayer hub, so do it here.
        $this->giveExtraTime((int) $this->getActivePlayerId());
        $this->globals->set(Game::PASS_COUNT, 0);
        $this->activeNextPlayer();
        // WHY: PLAY_REACT_RESUME has no 'next' key — High Noon plays use 'next' → HIGH_NOON.
        $this->gamestate->nextState($fromReactResume ? 'highNoon' : 'next');
    }

    /**
     * Add Ghost Rock to a player's stash and return the new total.
     */
    public function addGhostRockToStash(int $playerId, int $amount): int
    {
        // WHY: Prefer the stash+debt SELECT shape so FakeGame / Studio both return a row array.
        $row = $this->getObjectFromDB(
            "SELECT player_stash, player_bank_debt " .
            "FROM player WHERE player_id = {$playerId}"
        );
        $stash = (int) ($row['player_stash'] ?? 0) + $amount;
        $this->DbQuery(
            "UPDATE player SET player_stash = {$stash} WHERE player_id = {$playerId}"
        );

        return $stash;
    }

    /**
     * Remove Ghost Rock from a player's stash. Throws if the stash cannot cover $amount.
     *
     * @param string|null $message Optional translated log line replacing the default.
     * @param array<string, mixed> $extraArgs Substitution args used only by $message.
     *        Avoid 'card_id' / 'outfit_id': the client animates Ghost Rock from those.
     */
    public function removeGhostRockFromPlayerStash(int $playerId, int $amount, ?string $message = null, array $extraArgs = []): int
    {
        if ($amount <= 0) {
            return $this->getPlayerStash($playerId);
        }

        $stash = $this->getPlayerStash($playerId);
        if ($stash < $amount) {
            throw new UserException(clienttranslate('You do not have enough Ghost Rock'));
        }

        $remaining = $stash - $amount;
        $this->DbQuery(
            "UPDATE player SET player_stash = {$remaining} WHERE player_id = {$playerId}"
        );

        $players = $this->loadPlayersBasicInfos();
        $this->notifyAllPlayers(
            'stash',
            $message ?? clienttranslate('${player_name} pays ${amount} Ghost Rock (Stash: ${stash})'),
            [
                'player_id' => $playerId,
                'player_name' => $players[$playerId]['player_name'] ?? $this->getPlayerNameById($playerId),
                'amount' => $amount,
                'stash' => $remaining,
            ] + $extraArgs
        );

        return $remaining;
    }

    /**
     * High Noon Actin': open the list of available in-play Noon Actions (7s pattern).
     */
    public function actActin(): void
    {
        $this->checkAction('actActin');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        if ($this->getAvailableNoonActionsForPlayer($playerId) === []) {
            throw new UserException(clienttranslate('You have no Noon Action available'));
        }

        $this->globals->set(Game::CHOSEN_ACTION, '');
        $this->gamestate->nextState('actin');
    }

    /**
     * Player picked one Action from the Actin' list — enter that Action's GameState
     * (in-play) or leader/pay pipeline (hand Action).
     */
    public function actHighNoonActinChosen(string $actionId): void
    {
        $this->checkAction('actHighNoonActinChosen');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $actionId = trim($actionId);
        if ($actionId === '') {
            throw new UserException(clienttranslate('Choose a Noon Action'));
        }

        $action = $this->findAvailableNoonActionById($playerId, $actionId);
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $this->globals->set(Game::CHOSEN_ACTION, $action->Id);

        if ($action instanceof \Bga\Games\doomtown\cards\actions\HandAction) {
            $owner = $action->getOwningCard($this);
            $this->globals->set(Game::JOB_CARD_ID, $owner !== null ? $owner->Id : 0);
            $this->globals->set(Game::JOB_ACTION_ID, $action->Id);
            if ($action->RequiresLeaderSelected || $action->isJob()) {
                $this->gamestate->nextState('chooseLeader');
                return;
            }
            // WHY: No dedicated pay seat — stash deduct is atomic (Hire/Build shape),
            // not 7s Wealth-chip picking. Pay+announce+trigger here.
            $this->payAndTriggerInHandAction($action);
            return;
        }

        // WHY: Jobs printed on a card in play share the Job pipeline (announce → cost →
        // mark → posse …) rather than a one-shot card GameState like other Noon plays.
        if ($action->isJob()) {
            $this->startInPlayJob($action);
            return;
        }

        $this->transitionToChosenNoonAction($action);
    }

    /**
     * DT2e Jobs steps 1–2 for a Job ability on a card in play: announce, pay the Boot cost,
     * mark Used, then let the Action choose its mark and enter the shared Job sequence.
     *
     * WHY synchronous (no EventActionTriggered → EventTransition like hand Jobs): the mark
     * is often forced (single highest-bullets Dude) and must not cost the player a
     * pointless confirm click; the Action decides between auto-mark and its own pick state.
     * Only Dude-printed Jobs are wired — rulebook says the Dude is then the leader, so
     * there is no leader pick. Jobs on deeds/goods/outfits still need a leader-pick seat.
     */
    private function startInPlayJob(\Bga\Games\doomtown\cards\actions\CardAction $action): void
    {
        $playerId = (int) $this->getActivePlayerId();
        $owner = $action->getOwningCard($this);
        if (!$owner instanceof Dude || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $leaderId = $owner->Id;
        $this->globals->set(Game::JOB_CARD_ID, $owner->Id);
        $this->globals->set(Game::JOB_ACTION_ID, $action->Id);
        $this->globals->set(Game::JOB_LEADER_ID, $leaderId);
        $this->globals->set(Game::JOB_LEADER_PLAYER_ID, $playerId);

        $this->announceJob($playerId, $leaderId, $owner, $action->Id);
        // WHY no job card badge: the leader *is* the job card here ("X chooses X to lead X").
        $this->announceJobLeader($owner, $playerId);

        if ($action->bootsLeaderToStart()) {
            $this->world->queueEvent(
                EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $action->Id)
            );
        }
        // Drains EventJobAnnounced + the boot cost without a state transition.
        $this->world->runEvents(true);

        // WHY re-seat before setUsed: setUsed round-trips the owner through World RAM; the
        // boot event just changed Booted in DB, so a stale copy would un-boot the leader
        // (same trap as Allie / Ike).
        $owner = $this->getCardObjectFromDb($owner->Id);
        if (!$owner instanceof \Bga\Games\doomtown\cards\IHasActions) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $this->world->addCardToWorld($owner);
        $worldAction = $owner->getActionById($action->Id);
        if (!$worldAction instanceof \Bga\Games\doomtown\cards\actions\CardAction) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $worldAction->setUsed($this, true);
        $this->world->runEvents(true);

        $worldAction->beginJob($this);
    }

    /**
     * Hand Action: pick the Job / ability leader, then pay + trigger (no pay seat).
     */
    public function actSelectInHandActionLeader(int $dude_id): void
    {
        $this->checkAction('actSelectInHandActionLeader');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $actionId = (string) $this->globals->get(Game::CHOSEN_ACTION, '');
        $action = $this->findAvailableNoonActionById($playerId, $actionId);
        if (!$action instanceof \Bga\Games\doomtown\cards\actions\HandAction) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $leaders = $action->getLeadersForAction($playerId, $this);
        $leader = null;
        foreach ($leaders as $dude) {
            if ($dude->Id === $dude_id) {
                $leader = $dude;
                break;
            }
        }
        if ($leader === null) {
            throw new UserException(clienttranslate('That Dude cannot lead this Action'));
        }

        $this->globals->set(Game::JOB_LEADER_ID, $leader->Id);
        $this->globals->set(Game::JOB_LEADER_PLAYER_ID, $playerId);
        $this->payAndTriggerInHandAction($action);
    }

    /**
     * Deduct Action Ghost Rock from stash, announce, mark Used, queue ActionTriggered.
     * WHY: Collapsed former highNoonInHandActionPay — DT cost is stash GR (Hire/Build),
     * not a 7s Wealth-pay interactive seat. HandAction already gates affordability.
     */
    private function payAndTriggerInHandAction(
        \Bga\Games\doomtown\cards\actions\HandAction $action
    ): void {
        $playerId = (int) $this->getActivePlayerId();

        $owner = $action->getOwningCard($this);
        if ($owner === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $cost = $action->getTotalGhostRockCost($this);
        $stash = $this->getPlayerStash($playerId);
        if ($stash < $cost) {
            throw new UserException(clienttranslate('You do not have enough Ghost Rock'));
        }

        if ($cost > 0) {
            $remaining = $stash - $cost;
            $this->DbQuery(
                "UPDATE player SET player_stash = {$remaining} WHERE player_id = {$playerId}"
            );
        }

        $leaderId = (int) $this->globals->get(Game::JOB_LEADER_ID, 0);
        $this->globals->set(Game::JOB_CARD_ID, $owner->Id);
        $this->globals->set(Game::JOB_ACTION_ID, $action->Id);
        $this->globals->set(Game::JOB_LEADER_PLAYER_ID, $playerId);

        $players = $this->loadPlayersBasicInfos();
        $isJob = $action->isJob();
        // WHY: Jobs get their own "announces the job" log line (announceJob below);
        // keep this notify for the card-fly animation + stash update but silence the
        // log so the table does not read "plays Mugging" then "announces the job Mugging".
        $this->notifyAllPlayers(
            'actionCardPlayed',
            $isJob ? '' : clienttranslate('${player_name} plays ${card_inject_code}'),
            [
                'player_id' => $playerId,
                'player_name' => $players[$playerId]['player_name'] ?? '',
                'card_id' => $owner->Id,
                'card_inject_code' => $owner->getInjectCode(),
                'card' => $owner->getPropertyArray($this),
                'cost' => $cost,
                'stash' => $cost > 0 ? $stash - $cost : $stash,
            ]
        );

        if ($isJob) {
            // WHY: Announce (log + EventJobAnnounced) before the leader line and before
            // EventActionTriggered so the log reads announce → leader → mark steps, and
            // "when a job is announced" cards see the event ahead of the mark transition.
            $this->announceJob($playerId, $leaderId, $owner, $action->Id);
            $leaderCard = $leaderId > 0 ? $this->getCardObjectFromDb($leaderId) : null;
            if ($leaderCard instanceof \Bga\Games\doomtown\cards\Dude) {
                $this->announceJobLeader($leaderCard, $playerId, $owner);
                if ($action->bootsLeaderToStart()) {
                    $this->world->queueEvent(
                        EventFactory::createCardBootedEvent($playerId, $leaderCard->Id, $owner->Id, $action->Id)
                    );
                    $this->world->runEvents(true);
                }
            }
        }

        // WHY: Seat the hand card in World, then setUsed on *that* instance. findAvailable
        // / getOwningCard return fresh DB clones; setUsed on an orphan never reaches the
        // World copy ActionTriggered broadcasts to.
        $this->world->addCardToWorld($owner);
        $worldAction = $owner instanceof \Bga\Games\doomtown\cards\IHasActions
            ? $owner->getActionById($action->Id)
            : null;
        if (!$worldAction instanceof \Bga\Games\doomtown\cards\actions\HandAction) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $worldAction->setUsed($this, true);
        // WHY: DT2e 4.8 — card is played from hand on announce; once cost is paid and
        // the Action is announced it goes to its owner's discard pile (its ability still
        // resolves via the World instance + JOB_CARD_ID). Uses $owner so the World copy
        // sees the new Location.
        $this->discardPlayedHandAction($owner, $playerId);
        $this->world->queueEvent(
            EventFactory::createActionTriggeredEvent(
                $playerId,
                $leaderId,
                $owner->Id,
                $worldAction->Id
            )
        );
        // Transition to card GameState (e.g. 24216) via EventActionTriggered → EventTransition.
        $this->world->runEvents(false);
    }

    /**
     * @return list<array{card: \Bga\Games\doomtown\cards\Card, action: \Bga\Games\doomtown\cards\actions\CardAction}>
     */
    public function getAvailableNoonActionsForPlayer(int $playerId): array
    {
        $found = [];
        foreach ($this->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if (!$action instanceof \Bga\Games\doomtown\cards\actions\CardAction) {
                    continue;
                }
                // WHY: Resolution / Shootout Actions live on their shootout hubs, not Actin'.
                if ($action->isResolutionAction() || $action->isShootoutAction()) {
                    continue;
                }
                if ($action->isAvailableToPlayer($playerId, $this)) {
                    $found[] = ['card' => $card, 'action' => $action];
                }
            }
        }

        // WHY: DT2e 4.8 — Actin' also lists Noon abilities on Action cards in hand
        // (HandAction only; printed CardActions on Dudes/Deeds/Goods/Spells require in-play).
        foreach ($this->getHandCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if (!$action instanceof \Bga\Games\doomtown\cards\actions\HandAction) {
                    continue;
                }
                if ($action->isResolutionAction() || $action->isShootoutAction()) {
                    continue;
                }
                if ($action->isAvailableToPlayer($playerId, $this)) {
                    $found[] = ['card' => $card, 'action' => $action];
                }
            }
        }

        return $found;
    }

    /**
     * Action cards in the player's play hand that expose IHasActions.
     *
     * @return list<\Bga\Games\doomtown\cards\IHasActions>
     */
    public function getHandCardsWithActionsForPlayer(int $playerId): array
    {
        $hand = $this->getPlayerHandName($playerId);
        $cards = [];
        foreach ($this->cards->getCardsInLocation($hand) as $row) {
            $card = $this->getCardObjectFromDb((int) $row['id']);
            // WHY: Only Action cards (type Action) can be played via Actin' from hand;
            // Dudes, Deeds, Goods, and Spells must be in play to use their printed abilities.
            if (!$card instanceof \Bga\Games\doomtown\cards\Action) {
                continue;
            }
            if (!$card instanceof \Bga\Games\doomtown\cards\IHasActions) {
                continue;
            }
            // WHY: Hand cards use OwnerId; ControllerId may still be 0 until played.
            if ((int) $card->OwnerId !== $playerId) {
                continue;
            }
            $cards[] = $card;
        }

        return $cards;
    }

    /**
     * Goods in the player's play hand that print a Shootout attach play (Bowie Knife _24149).
     * WHY separate from getHandCardsWithActionsForPlayer: that helper is Action-card only
     * so printed Goods abilities cannot leak from hand at Noon.
     *
     * @return list<\Bga\Games\doomtown\cards\IHasActions>
     */
    public function getHandGoodsWithActionsForPlayer(int $playerId): array
    {
        $hand = $this->getPlayerHandName($playerId);
        $cards = [];
        foreach ($this->cards->getCardsInLocation($hand) as $row) {
            $card = $this->getCardObjectFromDb((int) $row['id']);
            if (!$card instanceof \Bga\Games\doomtown\cards\Goods) {
                continue;
            }
            if (!$card instanceof \Bga\Games\doomtown\cards\IHasActions) {
                continue;
            }
            if ((int) $card->OwnerId !== $playerId) {
                continue;
            }
            $cards[] = $card;
        }

        return $cards;
    }

    /**
     * @return list<array{card: \Bga\Games\doomtown\cards\Card, action: \Bga\Games\doomtown\cards\actions\CardAction}>
     */
    public function getAvailableShootoutActionsForPlayer(int $playerId): array
    {
        $found = [];
        foreach ($this->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if (!$action instanceof \Bga\Games\doomtown\cards\actions\CardAction) {
                    continue;
                }
                if (!$action->isShootoutAction()) {
                    continue;
                }
                if ($action->isAvailableToPlayer($playerId, $this)) {
                    $found[] = ['card' => $card, 'action' => $action];
                }
            }
        }
        foreach ($this->getHandCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if (!$action instanceof \Bga\Games\doomtown\cards\actions\HandAction) {
                    continue;
                }
                if (!$action->isShootoutAction()) {
                    continue;
                }
                if ($action->isAvailableToPlayer($playerId, $this)) {
                    $found[] = ['card' => $card, 'action' => $action];
                }
            }
        }
        // WHY: Bowie Knife is a Goods card played from hand as a Shootout play, not an
        // in-play Shootout ability. Noon scanners still ignore it (isShootoutAction).
        foreach ($this->getHandGoodsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if (!$action instanceof \Bga\Games\doomtown\cards\actions\CardAction) {
                    continue;
                }
                if (!$action->isShootoutAction()) {
                    continue;
                }
                if ($action->isAvailableToPlayer($playerId, $this)) {
                    $found[] = ['card' => $card, 'action' => $action];
                }
            }
        }

        return $found;
    }

    /**
     * @return list<array{id: string, sourceId: int, name: string, shortName: string, available: bool}>
     */
    public function getAvailableShootoutActionPropertiesForPlayer(int $playerId): array
    {
        $actions = [];
        foreach ($this->getAvailableShootoutActionsForPlayer($playerId) as $entry) {
            $actions[] = $entry['action']->getPropertyArray($this);
        }

        return $actions;
    }

    public function findAvailableShootoutActionById(
        int $playerId,
        string $actionId
    ): ?\Bga\Games\doomtown\cards\actions\CardAction {
        foreach ($this->getAvailableShootoutActionsForPlayer($playerId) as $entry) {
            $action = $entry['action'];
            if ($action->Id === $actionId) {
                return $action;
            }
        }

        return null;
    }

    /**
     * Map a chosen Shootout CardAction to its GameState transition key.
     */
    public function transitionToChosenShootoutAction(
        \Bga\Games\doomtown\cards\actions\CardAction $action
    ): void {
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24181) {
            $this->gamestate->nextState('24181');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24094) {
            $this->gamestate->nextState('24094');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24071) {
            $this->gamestate->nextState('24071');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24076) {
            $this->gamestate->nextState('24076');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24118) {
            $this->gamestate->nextState('24118');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24145) {
            $this->gamestate->nextState('24145');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24153) {
            $this->gamestate->nextState('24153');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24163) {
            $this->gamestate->nextState('24163');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24149) {
            $this->gamestate->nextState('24149');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24151) {
            $this->gamestate->nextState('24151');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24160) {
            $this->gamestate->nextState('24160');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24236) {
            $this->gamestate->nextState('24236');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24228) {
            $this->gamestate->nextState('24228');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24231) {
            $this->gamestate->nextState('24231');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24221) {
            $this->gamestate->nextState('24221');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24220) {
            $this->gamestate->nextState('24220');
            return;
        }

        throw new UserException(clienttranslate('That Action is not available'));
    }

    /**
     * @return list<array{card: \Bga\Games\doomtown\cards\Card, action: \Bga\Games\doomtown\cards\actions\CardAction}>
     */
    public function getAvailableResolutionActionsForPlayer(int $playerId): array
    {
        $found = [];
        foreach ($this->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if (!$action instanceof \Bga\Games\doomtown\cards\actions\CardAction) {
                    continue;
                }
                if (!$action->isResolutionAction()) {
                    continue;
                }
                if ($action->isAvailableToPlayer($playerId, $this)) {
                    $found[] = ['card' => $card, 'action' => $action];
                }
            }
        }
        foreach ($this->getHandCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if (!$action instanceof \Bga\Games\doomtown\cards\actions\HandAction) {
                    continue;
                }
                if (!$action->isResolutionAction()) {
                    continue;
                }
                if ($action->isAvailableToPlayer($playerId, $this)) {
                    $found[] = ['card' => $card, 'action' => $action];
                }
            }
        }

        return $found;
    }

    /**
     * @return list<array{card: \Bga\Games\doomtown\cards\Card, action: \Bga\Games\doomtown\cards\actions\CardAction}>
     */
    public function getAvailableGamblinCheatinResolutionActionsForPlayer(int $playerId): array
    {
        $found = [];
        foreach ($this->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if (!$action instanceof \Bga\Games\doomtown\cards\actions\CardAction) {
                    continue;
                }
                if (!$action->isCheatinResolutionAction()) {
                    continue;
                }
                if ($action->isAvailableToPlayer($playerId, $this)) {
                    $found[] = ['card' => $card, 'action' => $action];
                }
            }
        }
        foreach ($this->getHandCardsWithActionsForPlayer($playerId) as $card) {
            foreach ($card->getActions() as $action) {
                if (!$action instanceof \Bga\Games\doomtown\cards\actions\HandAction) {
                    continue;
                }
                if (!$action->isCheatinResolutionAction()) {
                    continue;
                }
                if ($action->isAvailableToPlayer($playerId, $this)) {
                    $found[] = ['card' => $card, 'action' => $action];
                }
            }
        }

        return $found;
    }

    /**
     * @return list<array{id: string, sourceId: int, name: string, shortName: string, available: bool}>
     */
    public function getAvailableGamblinCheatinResolutionActionPropertiesForPlayer(int $playerId): array
    {
        $actions = [];
        foreach ($this->getAvailableGamblinCheatinResolutionActionsForPlayer($playerId) as $entry) {
            $actions[] = $entry['action']->getPropertyArray($this);
        }

        return $actions;
    }

    public function findAvailableGamblinCheatinResolutionActionById(
        int $playerId,
        string $actionId
    ): ?\Bga\Games\doomtown\cards\actions\CardAction {
        foreach ($this->getAvailableGamblinCheatinResolutionActionsForPlayer($playerId) as $entry) {
            $action = $entry['action'];
            if ($action->Id === $actionId) {
                return $action;
            }
        }

        return null;
    }

    /**
     * @return list<array{id: string, sourceId: int, name: string, shortName: string, available: bool}>
     */
    public function getAvailableResolutionActionPropertiesForPlayer(int $playerId): array
    {
        $actions = [];
        foreach ($this->getAvailableResolutionActionsForPlayer($playerId) as $entry) {
            $actions[] = $entry['action']->getPropertyArray($this);
        }

        return $actions;
    }

    public function findAvailableResolutionActionById(
        int $playerId,
        string $actionId
    ): ?\Bga\Games\doomtown\cards\actions\CardAction {
        foreach ($this->getAvailableResolutionActionsForPlayer($playerId) as $entry) {
            $action = $entry['action'];
            if ($action->Id === $actionId) {
                return $action;
            }
        }

        return null;
    }

    /**
     * Map a chosen Resolution CardAction to its GameState transition key.
     */
    public function transitionToChosenResolutionAction(
        \Bga\Games\doomtown\cards\actions\CardAction $action,
        string $mode = 'shootout'
    ): void {
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24085) {
            $this->gamestate->nextState('24085');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24162Cheatin) {
            $this->gamestate->nextState('24162_cheatin');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24162) {
            $this->gamestate->nextState('24162');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24165) {
            $this->gamestate->nextState('24165');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24224) {
            $action->beginResolution($this, $mode);
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24240) {
            $action->beginResolution($this, $mode);
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24257) {
            $this->gamestate->nextState('24257');
            return;
        }

        throw new UserException(clienttranslate('That Action is not available'));
    }

    /**
     * Client button payloads for the Actin' choose-action list.
     *
     * @return list<array{id: string, sourceId: int, name: string, shortName: string, available: bool}>
     */
    public function getAvailableNoonActionPropertiesForPlayer(int $playerId): array
    {
        $actions = [];
        foreach ($this->getAvailableNoonActionsForPlayer($playerId) as $entry) {
            $actions[] = $entry['action']->getPropertyArray($this);
        }

        return $actions;
    }

    public function findAvailableNoonActionById(
        int $playerId,
        string $actionId
    ): ?\Bga\Games\doomtown\cards\actions\CardAction {
        foreach ($this->getAvailableNoonActionsForPlayer($playerId) as $entry) {
            $action = $entry['action'];
            if ($action->Id === $actionId) {
                return $action;
            }
        }

        return null;
    }

    /**
     * Map a chosen CardAction to its High Noon GameState transition key.
     */
    public function transitionToChosenNoonAction(
        \Bga\Games\doomtown\cards\actions\CardAction $action
    ): void {
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24009) {
            $this->gamestate->nextState('24009');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24012) {
            $this->gamestate->nextState('24012');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24078) {
            $this->gamestate->nextState('24078');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24079) {
            $this->gamestate->nextState('24079');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24081) {
            $this->gamestate->nextState('24081');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24112) {
            $this->gamestate->nextState('24112');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24113) {
            $this->gamestate->nextState('24113');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24114) {
            $this->gamestate->nextState('24114');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24111) {
            $this->gamestate->nextState('24111');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24105) {
            $this->gamestate->nextState('24105');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24116) {
            $this->gamestate->nextState('24116');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24123) {
            $this->gamestate->nextState('24123');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24121) {
            $this->gamestate->nextState('24121');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24141) {
            $this->gamestate->nextState('24141');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24125) {
            $this->gamestate->nextState('24125');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24117) {
            $this->gamestate->nextState('24117');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24015) {
            $this->gamestate->nextState('24015');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24077) {
            $this->gamestate->nextState('24077');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24155) {
            $this->gamestate->nextState('24155');
            return;
        }
        if ($action instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24216) {
            $this->gamestate->nextState('24216');
            return;
        }

        throw new UserException(clienttranslate('That Action is not available'));
    }

    /**
     * In-play cards that implement IHasActions for a player (outfit at home +
     * dudes/deeds/goods at play locations). Reads the Deck table so it stays
     * correct even when World RAM was built earlier in the request.
     *
     * @return list<\Bga\Games\doomtown\cards\IHasActions>
     */
    public function getInPlayCardsWithActionsForPlayer(int $playerId): array
    {
        $locations = $this->getAllPlayLocations();
        $cards = [];
        $seen = [];
        foreach ($locations as $location) {
            foreach ($this->cards->getCardsInLocation($location) as $row) {
                $card = $this->getCardObjectFromDb((int) $row['id']);
                if (!$card instanceof \Bga\Games\doomtown\cards\IHasActions) {
                    continue;
                }
                if ((int) $card->ControllerId !== $playerId) {
                    continue;
                }
                $cards[] = $card;
                $seen[$card->Id] = true;
            }
        }

        // WHY: Spells/goods with Actions live under Dude-{id}, not street seats.
        foreach ($this->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId !== $playerId) {
                continue;
            }
            $attachLoc = $this->getDudeAttachmentLocationName($dude->Id);
            foreach ($this->cards->getCardsInLocation($attachLoc) as $row) {
                $card = $this->getCardObjectFromDb((int) $row['id']);
                if (!$card instanceof \Bga\Games\doomtown\cards\IHasActions) {
                    continue;
                }
                if ((int) $card->ControllerId !== $playerId) {
                    continue;
                }
                if (isset($seen[$card->Id])) {
                    continue;
                }
                $cards[] = $card;
                $seen[$card->Id] = true;
            }
        }

        // WHY: Deed cards sit on StreetLeft/Right/OutOfTown — those streets are not in
        // getAllPlayLocations() (that list is dude seats: Town Square, homes, Deed-{id}).
        // Without this pass, Controller Noon Actions on deeds never appear in Actin'.
        foreach ($this->getAllInPlayDeeds() as $deed) {
            if (!$deed instanceof \Bga\Games\doomtown\cards\IHasActions) {
                continue;
            }
            if ((int) $deed->ControllerId !== $playerId) {
                continue;
            }
            if (isset($seen[$deed->Id])) {
                continue;
            }
            $cards[] = $deed;
            $seen[$deed->Id] = true;
        }

        return $cards;
    }

    /** After a High Noon pass: end phase or advance to the next player. */
    protected function advanceHighNoonAfterPass(): void
    {
        $passCount = (int) $this->globals->get(Game::PASS_COUNT, 0) + 1;
        $this->globals->set(Game::PASS_COUNT, $passCount);
        $playerCount = count($this->loadPlayersBasicInfos());
        if ($passCount >= $playerCount) {
            $this->gamestate->nextState('done');
            return;
        }

        // WHY: Same as advanceHighNoonAfterPlay — bank time for the passer before handoff.
        $this->giveExtraTime((int) $this->getActivePlayerId());
        $this->activeNextPlayer();
        $this->gamestate->nextState('next');
    }

    /**
     * Shared by every event-loop playerReaction state (7s5s pattern).
     * Card React handlers fill this in; scaffold returns to the events hub.
     */
    public function actReactionForState(string $reactionId): void
    {
        $this->checkAction('actReactionForState');
        $this->world->buildWorld();

        $sourceId = (int) $this->globals->get(Game::TRANSITION_SOURCE_ID, 0);
        $internalId = (string) $this->globals->get(Game::TRANSITION_INTERNAL_ID, '');
        $state = (int) ($this->gamestate->getCurrentMainStateId() ?? 0);

        if ($sourceId <= 0 || $internalId === '') {
            throw new UserException(clienttranslate('Unable to process React. Please try again or refresh the page.'));
        }

        $card = $this->world->getCardById($sourceId);
        if (!$card instanceof IHasReacts) {
            throw new UserException(clienttranslate('That React is not available'));
        }

        $card->reactFromCard($this, $state, $internalId, $reactionId);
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
     * Return from pay-for-React UI / High Noon sub-states to the previous step.
     */
    public function actBack(): void
    {
        $this->checkAction('actBack');
        // WHY: Leaving sub-flows clears staged picks so a later play starts clean.
        $this->globals->set(Game::MOVE_DUDE_CARD_ID, 0);
        $this->globals->set(Game::BUY_GOODS_CARD_ID, 0);
        $this->globals->set(Game::LEARN_SPELL_CARD_ID, 0);
        $this->globals->set(Game::INVENT_GADGET_CARD_ID, 0);
        $this->globals->set(Game::INVENT_GADGET_INVENTOR_ID, 0);
        $this->globals->set(Game::SHOOTOUT_ABILITY_TARGET_ID, 0);
        $this->globals->set(Game::PULL_CARD_ID, 0);
        $this->globals->set(Game::CHOSEN_ACTION, '');
        // WHY: After the first Trade Goods move, Cancel is hidden — only Done ends the play.
        if ((string) $this->globals->get(Game::TRADE_LOCATION, '') !== ''
            && (int) $this->globals->get(Game::TRADE_MOVES_THIS_PLAY, 0) > 0) {
            throw new UserException(clienttranslate('Finish trading with Done'));
        }
        $this->clearTradeGoodsStaging();
        $this->clearCallOutStaging();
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

}
