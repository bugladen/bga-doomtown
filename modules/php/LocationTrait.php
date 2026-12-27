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
 * Board locations (home, Town Square, deeds) and DT2e adjacency / Noon-move boot rules.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown;

use Bga\Games\doomtown\cards\Card;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\Spell;

trait LocationTrait
{
    public function getDeedLocationName(int $deedId): string
    {
        return 'Deed-' . $deedId;
    }

    public function getDudeAttachmentLocationName(int $dudeId): string
    {
        return 'Dude-' . $dudeId;
    }

    public function parseDudeIdFromAttachmentLocation(string $location): ?int
    {
        if (preg_match('/^Dude-(\d+)$/', $location, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    /**
     * DT2e: you always control your home; never Town Square or an opponent's home;
     * deeds are controlled by their current ControllerId.
     */
    public function playerControlsLocation(int $playerId, string $location): bool
    {
        if ($this->isTownSquareLocation($location)) {
            return false;
        }

        $homeOwner = $this->parseHomePlayerId($location);
        if ($homeOwner !== null) {
            return $homeOwner === $playerId;
        }

        $deedId = $this->parseDeedIdFromLocation($location);
        if ($deedId !== null) {
            $deed = $this->getCardObjectFromDb($deedId);
            return $deed instanceof Deed && (int) $deed->ControllerId === $playerId;
        }

        return false;
    }

    /**
     * Unbooted Dudes this player controls that sit at a location they control
     * (eligible to attach bought goods / learned spells).
     *
     * @return list<Dude>
     */
    public function getGoodsAttachableDudesForPlayer(int $playerId): array
    {
        $eligible = [];
        foreach ($this->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId !== $playerId) {
                continue;
            }
            if ($dude->Booted) {
                continue;
            }
            if (!$this->isValidPlayLocation($dude->Location)) {
                continue;
            }
            if (!$this->playerControlsLocation($playerId, $dude->Location)) {
                continue;
            }
            $eligible[] = $dude;
        }

        return $eligible;
    }

    /**
     * Goods currently attached to a Dude (location Dude-{id}).
     *
     * @return list<Goods>
     */
    public function getGoodsAttachedToDude(int $dudeId): array
    {
        $goods = [];
        $location = $this->getDudeAttachmentLocationName($dudeId);
        foreach ($this->cards->getCardsInLocation($location) as $row) {
            $card = $this->getCardObjectFromDb((int) $row['id']);
            if ($card instanceof Goods) {
                $goods[] = $card;
            }
        }

        return $goods;
    }

    /**
     * Whether $dude already has an attached Goods with $keyword (Weapon / Horse / Attire).
     */
    public function dudeHasAttachedKeyword(int $dudeId, string $keyword): bool
    {
        foreach ($this->getGoodsAttachedToDude($dudeId) as $goods) {
            if ($goods->hasKeyword($keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Re-fold dudes whose attached Goods change with board/shootout state (Bowie Knife).
     *
     * WHY a dedicated sweep: posse membership, opposing Weapon boot, and shootout end
     * do not attach/detach the knife, so the host would keep a stale ModifiedBullets / Stud.
     */
    public function refreshConditionalGoodsAttachmentBonuses(int $sourceId = 0): void
    {
        foreach ($this->getAllInPlayDudes() as $dude) {
            $needs = false;
            foreach ($this->getGoodsAttachedToDude($dude->Id) as $goods) {
                if ($goods->hasConditionalAttachmentStats()) {
                    $needs = true;
                    break;
                }
            }
            if (!$needs) {
                continue;
            }
            $this->refreshDudeAttachmentBonuses($dude, $sourceId);
            if (isset($this->world)) {
                $this->world->addCardToWorld($dude);
            }
        }
    }

    /**
     * Spells currently attached to a Dude (location Dude-{id}).
     * Totems attach to locations, not Dudes — they never appear here via 4.4.
     *
     * @return list<Spell>
     */
    public function getSpellsAttachedToDude(int $dudeId): array
    {
        $spells = [];
        $location = $this->getDudeAttachmentLocationName($dudeId);
        foreach ($this->cards->getCardsInLocation($location) as $row) {
            $card = $this->getCardObjectFromDb((int) $row['id']);
            if ($card instanceof Spell) {
                $spells[] = $card;
            }
        }

        return $spells;
    }

    /**
     * Whether $dude has the skill keyword required to attach $spell (DT2e 4.4).
     * Rating 0 still counts (e.g. Blessed 0).
     */
    public function dudeCanAttachSpell(Dude $dude, Spell $spell): bool
    {
        $skill = $spell->getRequiredSpellcasterSkill();
        if ($skill === null) {
            return false;
        }

        return $dude->getKeywordRating($skill) !== null;
    }

    /**
     * Unbooted Dudes at controlled locations who can attach this specific spell.
     *
     * @return list<Dude>
     */
    public function getSpellAttachableDudesForPlayer(int $playerId, Spell $spell): array
    {
        $eligible = [];
        foreach ($this->getGoodsAttachableDudesForPlayer($playerId) as $dude) {
            if ($this->dudeCanAttachSpell($dude, $spell)) {
                $eligible[] = $dude;
            }
        }

        return $eligible;
    }

    /**
     * Attachable casters who can pay this spell's location-specific cost.
     *
     * WHY separate from getSpellAttachableDudesForPlayer: Spell::getEffectiveCost
     * walks attachable dudes to find the cheapest seat. Filtering stash there
     * would recurse. Select-dude / attach re-check affordability at the chosen seat.
     *
     * @return list<Dude>
     */
    public function getAffordableSpellAttachableDudesForPlayer(int $playerId, Spell $spell, int $stash): array
    {
        $affordable = [];
        foreach ($this->getSpellAttachableDudesForPlayer($playerId, $spell) as $dude) {
            if ($spell->getEffectiveCostAtLocation($this, $playerId, (string) $dude->Location) <= $stash) {
                $affordable[] = $dude;
            }
        }

        return $affordable;
    }

    /**
     * Ghost Rock discount for spells played at $location (Mount Moriah _24120).
     * Homes and Town Square are never a deed seat, so they return 0.
     */
    public function getSpellCostReductionAtLocation(string $location): int
    {
        $deedId = $this->parseDeedIdFromLocation($location);
        if ($deedId === null) {
            return 0;
        }

        $deed = $this->getCardObjectFromDb($deedId);
        if (!$deed instanceof Deed || !$deed->isInPlay()) {
            return 0;
        }

        return max(0, $deed->getSpellCostReductionAtThisLocation($this));
    }

    /**
     * @return list<int>
     */
    public function getTradedGoodsThisTurn(): array
    {
        $raw = $this->globals->get(Game::TRADED_GOODS_THIS_TURN, '[]');
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        $ids = [];
        foreach ($decoded as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    public function markGoodsTradedThisTurn(int $goodsId): void
    {
        $ids = $this->getTradedGoodsThisTurn();
        if (!in_array($goodsId, $ids, true)) {
            $ids[] = $goodsId;
        }
        $this->globals->set(Game::TRADED_GOODS_THIS_TURN, json_encode(array_values($ids)));
    }

    /**
     * DT2e 4.3: goods eligible to leave a Dude via Trade Goods Noon play.
     * Spells are not Goods. Booted goods may be given away. Already-traded
     * goods this turn and "cannot be traded" cards are excluded.
     *
     * @return list<Goods>
     */
    public function getTradableGoodsOnDude(int $dudeId): array
    {
        $blocked = array_fill_keys($this->getTradedGoodsThisTurn(), true);
        $eligible = [];
        foreach ($this->getGoodsAttachedToDude($dudeId) as $goods) {
            if (isset($blocked[$goods->Id])) {
                continue;
            }
            if (!$goods->canBeTraded()) {
                continue;
            }
            if ($goods->hasKeyword('Improvement')) {
                continue;
            }
            $eligible[] = $goods;
        }

        return $eligible;
    }

    /**
     * Whether $toDude may receive goods via Trade Goods (unbooted, controlled location).
     */
    public function canReceiveTradedGoods(Dude $toDude, int $playerId): bool
    {
        if ((int) $toDude->ControllerId !== $playerId) {
            return false;
        }
        if ($toDude->Booted) {
            return false;
        }
        if (!$this->isValidPlayLocation($toDude->Location)) {
            return false;
        }

        return $this->playerControlsLocation($playerId, $toDude->Location);
    }

    /**
     * Your in-play Dudes at $location (any boot state).
     *
     * @return list<Dude>
     */
    public function getPlayerDudesAtLocation(string $location, int $playerId): array
    {
        $dudes = [];
        foreach ($this->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId !== $playerId) {
                continue;
            }
            if ($dude->Location !== $location) {
                continue;
            }
            $dudes[] = $dude;
        }

        return $dudes;
    }

    /**
     * DT2e 4.3: two of your Dudes at the same location you control, with at
     * least one legal goods transfer (giver may be booted; receiver must not).
     */
    public function canTradeGoodsBetweenDudes(Dude $a, Dude $b, int $playerId): bool
    {
        if ($a->Id === $b->Id) {
            return false;
        }
        if ((int) $a->ControllerId !== $playerId || (int) $b->ControllerId !== $playerId) {
            return false;
        }
        if (!$this->isValidPlayLocation($a->Location) || $a->Location !== $b->Location) {
            return false;
        }
        if (!$this->playerControlsLocation($playerId, $a->Location)) {
            return false;
        }

        $aCanReceive = $this->canReceiveTradedGoods($a, $playerId);
        $bCanReceive = $this->canReceiveTradedGoods($b, $playerId);
        if ($aCanReceive && $this->getTradableGoodsOnDude($b->Id) !== []) {
            return true;
        }
        if ($bCanReceive && $this->getTradableGoodsOnDude($a->Id) !== []) {
            return true;
        }

        return false;
    }

    /**
     * Whether your Dudes at $location can still move at least one goods (DT2e 4.3).
     */
    public function canTradeGoodsAtLocation(string $location, int $playerId): bool
    {
        if (!$this->isValidPlayLocation($location)
            || !$this->playerControlsLocation($playerId, $location)) {
            return false;
        }

        return $this->getMovableTradeTransfersAtLocation($location, $playerId) !== [];
    }

    /**
     * Every legal single-goods transfer among your Dudes at $location.
     *
     * @return list<array{goodsId: int, fromDudeId: int, toDudeId: int}>
     */
    public function getMovableTradeTransfersAtLocation(string $location, int $playerId): array
    {
        $dudes = $this->getPlayerDudesAtLocation($location, $playerId);
        if (count($dudes) < 2) {
            return [];
        }

        $receivers = [];
        foreach ($dudes as $dude) {
            if ($this->canReceiveTradedGoods($dude, $playerId)) {
                $receivers[] = $dude;
            }
        }
        if ($receivers === []) {
            return [];
        }

        $movable = [];
        foreach ($dudes as $from) {
            $goodsList = $this->getTradableGoodsOnDude($from->Id);
            if ($goodsList === []) {
                continue;
            }
            foreach ($receivers as $to) {
                if ($to->Id === $from->Id) {
                    continue;
                }
                foreach ($goodsList as $goods) {
                    $movable[] = [
                        'goodsId' => $goods->Id,
                        'fromDudeId' => $from->Id,
                        'toDudeId' => $to->Id,
                    ];
                }
            }
        }

        return $movable;
    }

    /**
     * Controlled locations where the player can start a Trade Goods play (DT2e 4.3).
     *
     * @return list<array{location: string, label: string}>
     */
    public function getTradeLocationsForPlayer(int $playerId): array
    {
        $locations = [];
        $seen = [];
        foreach ($this->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId !== $playerId) {
                continue;
            }
            $loc = (string) $dude->Location;
            if ($loc === '' || isset($seen[$loc])) {
                continue;
            }
            $seen[$loc] = true;
            if (!$this->canTradeGoodsAtLocation($loc, $playerId)) {
                continue;
            }
            $locations[] = [
                'location' => $loc,
                'label' => $this->getPlayLocationLabel($loc, $playerId),
            ];
        }

        return $locations;
    }

    public function playerCanTradeGoods(int $playerId): bool
    {
        return $this->getTradeLocationsForPlayer($playerId) !== [];
    }

    /**
     * Reattach goods under another Dude; boot state is preserved (DT2e 4.3).
     * Refreshes Modified* attachment bonuses on both Dudes and queues
     * EventCardControlChanged when ModifiedControl actually changes.
     */
    public function moveAttachedGoodsToDude(Goods $goods, Dude $toDude, int $playerId): void
    {
        $fromDudeId = $this->parseDudeIdFromAttachmentLocation($goods->Location);

        $location = $this->getDudeAttachmentLocationName($toDude->Id);
        $order = (int) $this->cards->countCardsInLocation($location) + 1;
        $goods->OwnerId = $playerId;
        $goods->ControllerId = $playerId;
        $this->moveCard($goods->Id, $location, $order, $goods);
        $this->updateCardObjectInDb($goods);

        if ($fromDudeId !== null && $fromDudeId !== $toDude->Id) {
            $fromDude = $this->getCardObjectFromDb($fromDudeId);
            if ($fromDude instanceof Dude) {
                $previous = (int) $fromDude->ModifiedControl;
                $this->commitCardControlChange($fromDude, $previous, $goods->Id);
            }
        }
        $previousTo = (int) $toDude->ModifiedControl;
        $this->commitCardControlChange($toDude, $previousTo, $goods->Id);
    }

    /**
     * After mutating a card's control (caller mutates first): refresh/persist Modified*,
     * sync World RAM, and queue EventCardControlChanged when ModifiedControl changed.
     *
     * Accepts Dude or Deed. Dude path rebuilds attachment / Bonus / TurnControl; Deed path
     * persists ModifiedControl as-is (callers use refreshDeedAbilityControl to recompute
     * ability CP first — Cattle Market _24122).
     *
     * WHY central: Allie / Sloane / Lawrence / Studio / TurnControl clear / goods trade
     * must not hand-roll refresh + world sync and skip the event (Miranda reacts; wipe trap).
     * Capture $previousModifiedControl *before* clearTurnControl — that method already
     * nudges ModifiedControl, so reading after clear would miss the delta.
     */
    public function commitCardControlChange(Card $card, int $previousModifiedControl, int $sourceId = 0): void
    {
        if ($card instanceof Dude) {
            // WHY pass sourceId: Miranda influence unlock from a CP grant should credit the source.
            $this->refreshDudeAttachmentBonuses($card, $sourceId);
        } elseif ($card instanceof Deed) {
            // WHY: Deeds have no attachment/TurnControl rebuild yet — persist caller mutation.
            $this->updateCardObjectInDb($card);
        } else {
            return;
        }

        if (isset($this->world)) {
            // WHY buildWorld first: otherwise a later getCardById rebuilds RAM from the DB and
            // drops this instance (same wipe trap as setBountyOnDude / Allie BonusControl).
            $this->world->buildWorld();
            $this->world->addCardToWorld($card);
        }

        $control = (int) $card->ModifiedControl;
        if ($previousModifiedControl === $control) {
            return;
        }

        if (!isset($this->world)) {
            return;
        }

        $this->world->queueEvent(EventFactory::createCardControlChangedEvent(
            $card->Id,
            (int) $card->ControllerId,
            $previousModifiedControl,
            $control,
            $sourceId
        ));
    }

    /**
     * After mutating a deed's ModifiedProduction (caller mutates first): persist,
     * sync World RAM, and queue EventCardProductionChanged when the value changed.
     *
     * WHY central: Long Strides Ranch ability edges and The Orphanage timed +2
     * must not hand-roll persist + world sync and skip the event.
     */
    public function commitCardProductionChange(
        Deed $deed,
        int $previousModifiedProduction,
        int $sourceId = 0
    ): void {
        $deed->IsUpdated = true;
        $this->updateCardObjectInDb($deed);

        if (isset($this->world)) {
            // WHY buildWorld first: otherwise a later getCardById rebuilds RAM from the DB and
            // drops this instance (same wipe trap as commitCardControlChange).
            $this->world->buildWorld();
            $this->world->addCardToWorld($deed);
        }

        $production = (int) $deed->ModifiedProduction;
        if ($previousModifiedProduction === $production) {
            return;
        }

        if (!isset($this->world)) {
            return;
        }

        $this->world->queueEvent(EventFactory::createCardProductionChangedEvent(
            $deed->Id,
            (int) $deed->ControllerId,
            $previousModifiedProduction,
            $production,
            $sourceId
        ));
    }

    /**
     * Permanent CP grant (Allie _24078, Sloane Gang Nightfall CP). Printed Control untouched.
     */
    public function addBonusControlToDude(Dude $dude, int $amount = 1, int $sourceId = 0): void
    {
        if ($amount === 0) {
            return;
        }

        $previous = (int) $dude->ModifiedControl;
        $dude->BonusControl += $amount;
        $this->commitCardControlChange($dude, $previous, $sourceId);
    }

    /**
     * Absolute BonusControl set (Studio debug_SetControl). Optionally clears TurnControl
     * so effect-granted CP matches $bonusControl exactly.
     */
    public function setBonusControlOnDude(
        Dude $dude,
        int $bonusControl,
        int $sourceId = 0,
        bool $clearTurnControl = false
    ): void {
        if ($bonusControl < 0) {
            $bonusControl = 0;
        }

        $previous = (int) $dude->ModifiedControl;
        $dude->BonusControl = $bonusControl;
        if ($clearTurnControl) {
            $dude->clearTurnControl();
        }
        $this->commitCardControlChange($dude, $previous, $sourceId);
    }

    /**
     * Temporary CP (Lawrence _24081). Bound to $boundLocation when non-empty.
     */
    public function addTurnControlToDude(
        Dude $dude,
        int $amount,
        string $boundLocation,
        int $sourceId = 0
    ): void {
        if ($amount === 0) {
            return;
        }

        $previous = (int) $dude->ModifiedControl;
        $dude->TurnControl += $amount;
        $dude->TurnControlLocation = $boundLocation;
        $this->commitCardControlChange($dude, $previous, $sourceId);
    }

    /**
     * Drop temporary CP and commit the ModifiedControl delta (Nightfall / leave location).
     *
     * @return int control points removed (0 when none were active)
     */
    public function clearTurnControlOnDude(Dude $dude, int $sourceId = 0): int
    {
        if ($dude->TurnControl <= 0) {
            return 0;
        }

        $previous = (int) $dude->ModifiedControl;
        $removed = $dude->clearTurnControl();
        $this->commitCardControlChange($dude, $previous, $sourceId);

        return $removed;
    }

    /**
     * Effective board-seat bullet type for a Dude: printed Shooter plus any
     * attached Goods that explicitly grant Stud or Draw (ignoring Bonus / empty).
     *
     * WHY: Separate from ShootoutTrait::getEffectiveBulletType() so board seats
     * and Dude hover reflect permanent attachment Stud/Draw (e.g. Pearl-Handled
     * Revolver _24156) without leaking temporary shootout-only overrides.
     */
    public function getDudeAttachmentBulletType(Dude $dude): string
    {
        $type = $dude->Shooter;
        if ($dude->Id <= 0 || !$dude->isInPlay()) {
            return $type;
        }

        foreach ($this->getGoodsAttachedToDude($dude->Id) as $goods) {
            // WHY effective: Bowie Knife _24149 grants Stud only while its shutoff is off.
            $shooter = $goods->getEffectiveShooter($this);
            if (stripos($shooter, 'Stud') !== false) {
                $type = 'Stud';
            } elseif (stripos($shooter, 'Draw') !== false) {
                $type = 'Draw';
            }
        }

        // WHY after goods: a Dude While ("he is a stud") must win over a goods Draw
        // grant while the Dude predicate still holds (Erik _24070 + Melee Weapon).
        $override = $dude->getAbilityShooterOverride($this);
        if ($override === 'Stud' || $override === 'Draw') {
            $type = $override;
        }

        return $type;
    }

    /**
     * Rebuild Dude ModifiedBullets / ModifiedInfluence / ModifiedControl from
     * printed values plus permanent BonusControl / TurnControl plus attached goods
     * bonuses plus continuous ability bonuses (DT2e card anatomy). Null printed
     * goods stats contribute nothing; 0 still counts as a bonus of 0.
     *
     * Queues EventCardInfluenceChanged when ModifiedInfluence actually changes
     * (goods attach/detach, Miranda While, etc.). Skip leave-play locations — same
     * WHY as ability-bonus log noise.
     */
    public function refreshDudeAttachmentBonuses(Dude $dude, int $sourceId = 0): void
    {
        $previousBullets = (int) $dude->ModifiedBullets;
        $previousShooter = $dude->ModifiedShooter !== '' ? $dude->ModifiedShooter : $dude->Shooter;
        $previousInfluence = (int) $dude->ModifiedInfluence;
        $previousValue = (int) $dude->ModifiedValue;

        // WHY: Bullets stays printed; TurnBullets (until Nightfall), NextNoonBullets
        // (until Noon next turn), and ShootoutBullets (until shootout end) must be
        // rebuilt here so attachment / CP refreshes do not drop them.
        $dude->ModifiedBullets = $dude->Bullets + $dude->TurnBullets + $dude->NextNoonBullets + $dude->ShootoutBullets;
        // WHY: Influence stays printed; TurnInfluence (until Nightfall) and NextNoonInfluence
        // (until Noon next turn) must be rebuilt here so attachment / CP refreshes do not drop them.
        $dude->ModifiedInfluence = $dude->Influence + $dude->TurnInfluence + $dude->NextNoonInfluence;
        // WHY: Control stays printed; BonusControl is permanent card-effect CP.
        // TurnControl is temporary CP (until end of turn / leaving a location) — it must be
        // rebuilt here too or any attachment refresh would silently drop it mid-turn.
        $dude->ModifiedControl = $dude->Control + $dude->BonusControl + $dude->TurnControl;
        $attachmentValueBonus = 0;

        foreach ($this->getGoodsAttachedToDude($dude->Id) as $goods) {
            // WHY effective: Bowie Knife _24149 drops its +1 while an opposing unbooted gun is out.
            $bulletBonus = $goods->getEffectiveBullets($this);
            if ($bulletBonus !== null) {
                $dude->ModifiedBullets += (int) $bulletBonus;
            }
            if ($goods->Influence !== null) {
                $dude->ModifiedInfluence += (int) $goods->Influence;
            }
            if ($goods->Control !== null) {
                $dude->ModifiedControl += (int) $goods->Control;
            }
            $attachmentValueBonus += $goods->getHostValueBonus();
        }
        $dude->applyAttachmentValueBonus($attachmentValueBonus);

        // WHY after control + goods: "While has a control point" (Miranda _24082) must
        // see the rebuilt ModifiedControl; a flag ±N would be wiped on the next attach.
        $dude->ModifiedControl = max(0, $dude->ModifiedControl);
        $newInfBonus = $dude->getAbilityInfluenceBonus($this);
        // WHY separate from Dude While bonuses: Hustings (_24110) is a street-deed trait.
        // Mixing it into AppliedAbilityInfluenceBonus would make Miranda log "gets +1
        // influence" whenever a dude unboots at home under Hustings.
        $newDeedInfBonus = $this->getDeedInfluenceBonusForDude($dude);
        $newBulletBonus = $dude->getAbilityBulletBonus($this);
        // WHY max(0, ...): DT2e Maximums & Minimums — default minimum for number values
        // is 0 for gameplay purposes. Raw Turn* / Bonus* fields stay unclamped so +/-
        // modifiers still stack properly before flooring the effective Modified* stat.
        $dude->ModifiedInfluence = max(0, $dude->ModifiedInfluence + $newInfBonus + $newDeedInfBonus);
        $dude->ModifiedBullets = max(0, $dude->ModifiedBullets + $newBulletBonus);

        $oldInfBonus = $dude->AppliedAbilityInfluenceBonus;
        $oldBulletBonus = $dude->AppliedAbilityBulletBonus;
        $oldDeedInfBonus = (int) $dude->AppliedDeedInfluenceBonus;
        if ($newInfBonus !== $oldInfBonus || $newBulletBonus !== $oldBulletBonus) {
            $dude->AppliedAbilityInfluenceBonus = $newInfBonus;
            $dude->AppliedAbilityBulletBonus = $newBulletBonus;
            // WHY skip leave-play: discard/ace already log; a second "loses +1 influence" is noise.
            if (!$this->isDiscardOrBootHillLocation($dude->Location)) {
                $dude->notifyAbilityStatBonusChanged(
                    $this,
                    $oldInfBonus,
                    $newInfBonus,
                    $oldBulletBonus,
                    $newBulletBonus
                );
            }
        }

        if ($newDeedInfBonus !== $oldDeedInfBonus) {
            $dude->AppliedDeedInfluenceBonus = $newDeedInfBonus;
            // WHY skip leave-play: discard/ace already log; restoring home influence is noise.
            if (!$this->isDiscardOrBootHillLocation($dude->Location)) {
                $this->notifyDudeDeedInfluenceBonusChanged(
                    $dude,
                    $oldDeedInfBonus,
                    $newDeedInfBonus,
                    $sourceId
                );
            }
        }

        $newShooter = $this->getDudeAttachmentBulletType($dude);
        $dude->ModifiedShooter = $newShooter;

        $this->updateCardObjectInDb($dude);

        if (
            $previousShooter !== $newShooter
            && isset($this->world)
            && !$this->isDiscardOrBootHillLocation($dude->Location)
        ) {
            $this->world->queueEvent(EventFactory::createCardBulletTypeChangedEvent(
                $dude->Id,
                (int) $dude->ControllerId,
                $previousShooter,
                $newShooter,
                $sourceId
            ));
        }

        $bullets = (int) $dude->ModifiedBullets;
        if (
            $previousBullets !== $bullets
            && isset($this->world)
            && !$this->isDiscardOrBootHillLocation($dude->Location)
        ) {
            // WHY buildWorld + addCardToWorld + drain: recruit / move / grant callers do not
            // always hit a later runEvents, and World RAM may still hold a stale Dude.
            // EventHub must send dudeBulletsChanged with the new ModifiedBullets so the
            // board badge and hover update (same pattern as cardValueChanged above).
            $this->world->buildWorld();
            $this->world->addCardToWorld($dude);
            $this->world->queueEvent(EventFactory::createCardBulletsChangedEvent(
                $dude->Id,
                (int) $dude->ControllerId,
                $previousBullets,
                $bullets,
                $sourceId
            ));
            $this->world->runEvents(true);
        }

        $influence = (int) $dude->ModifiedInfluence;
        if (
            $previousInfluence !== $influence
            && isset($this->world)
            && !$this->isDiscardOrBootHillLocation($dude->Location)
        ) {
            // WHY buildWorld + addCardToWorld + drain: boot / move / Hustings enter
            // callers do not always hit a later runEvents. EventHub must send
            // dudeInfluenceChanged with the new ModifiedInfluence so the badge pulses.
            $this->world->buildWorld();
            $this->world->addCardToWorld($dude);
            $this->world->queueEvent(EventFactory::createCardInfluenceChangedEvent(
                $dude->Id,
                (int) $dude->ControllerId,
                $previousInfluence,
                $influence,
                $sourceId
            ));
            $this->world->runEvents(true);
        }

        $value = (int) $dude->ModifiedValue;
        if (
            $previousValue !== $value
            && isset($this->world)
            && !$this->isDiscardOrBootHillLocation($dude->Location)
        ) {
            // WHY buildWorld + addCardToWorld + drain: attachGoodsToDude / trade / discard
            // callers do not always hit a later runEvents, and World RAM may still hold a
            // stale Dude instance; EventHub must send cardValueChanged with the new value.
            $this->world->buildWorld();
            $this->world->addCardToWorld($dude);
            $this->world->queueEvent(EventFactory::createCardValueChangedEvent(
                $dude->Id,
                (int) $dude->ControllerId,
                $previousValue,
                $value,
                $sourceId
            ));
            $this->world->runEvents(true);
        }
    }

    /**
     * Tell clients a Dude lost temporary control points (leaving the bounded location,
     * or Nightfall). Repaints the Dude CP badge and the controller's Control total.
     */
    public function notifyDudeTurnControlEnded(Dude $dude): void
    {
        $playerId = (int) $dude->ControllerId;
        $this->notifyAllPlayers(
            'dudeControlChanged',
            clienttranslate('${dude_inject_code} loses a temporary control point'),
            [
                'player_id' => $playerId,
                'player_name' => $this->getPlayerNameById($playerId),
                'dude_inject_code' => $dude->getInjectCode(),
                'card_id' => $dude->Id,
                'dude' => $dude->getPropertyArray($this),
                'control' => $this->getTotalControlForPlayer($playerId),
                // WHY: CP loss can drop continuous influence (Miranda _24082); panel must move.
                'influence' => $this->getTotalInfluenceForPlayer($playerId),
            ]
        );
    }

    /**
     * Empty-log sync when a bullets-for-control Dude (Rattler _24094) enters or leaves a
     * deed seat. Client repaints influence-as-bullets + reminder token from `dude` props.
     *
     * WHY edge-only: deed→deed stays active; no flash. Fired from moveCard so job / flee /
     * Noon move all share one choke point.
     */
    public function notifyDudeBulletsForControlIfChanged(
        Dude $dude,
        string $fromLocation,
        string $toLocation
    ): void {
        $wasAtDeed = $this->parseDeedIdFromLocation($fromLocation) !== null;
        $nowAtDeed = $this->parseDeedIdFromLocation($toLocation) !== null;
        if ($wasAtDeed === $nowAtDeed) {
            return;
        }

        $this->notifyAllPlayers(
            'dudeBulletsForControlChanged',
            '',
            [
                'card_id' => $dude->Id,
                'dude' => $dude->getPropertyArray($this),
                'active' => $nowAtDeed,
                'from_location' => $fromLocation,
                'to_location' => $toLocation,
            ]
        );
    }

    /**
     * Nightfall: end every "until the end of the turn" control bonus this player's Dudes hold
     * (DT2e §6 — Nightfall "ends the effects of any ability or trait that lasts until the end
     * of the turn"). Reads Deck rows and re-syncs World RAM so a stale World copy cannot
     * write the bonus back.
     */
    public function endTurnControlForPlayer(int $playerId): void
    {
        foreach ($this->getInPlayDudesForPlayer($playerId) as $dude) {
            if ($dude->TurnControl <= 0) {
                continue;
            }
            // WHY clearTurnControlOnDude: refresh + EventCardControlChanged + World sync.
            $this->clearTurnControlOnDude($dude, 0);
            $this->notifyDudeTurnControlEnded($dude);
        }
    }

    /**
     * Grant temporary influence that lasts until end of turn (Nightfall), e.g. Noon
     * abilities like Yan Li's Tailoring (_24112). Rebuilds ModifiedInfluence (which
     * queues EventCardInfluenceChanged), syncs World RAM, and re-evaluates deed
     * control if the Dude is standing at a deed seat.
     */
    public function addTurnInfluenceToDude(Dude $dude, int $amount = 1, int $sourceId = 0): void
    {
        if ($amount === 0) {
            return;
        }

        if ($amount < 0) {
            $this->eventCheckAbilityInfluenceReduction($dude, $sourceId, -$amount);
        }

        $dude->TurnInfluence += $amount;
        $this->refreshDudeAttachmentBonuses($dude, $sourceId);
        if (isset($this->world)) {
            $this->world->addCardToWorld($dude);
        }

        $deedId = $this->parseDeedIdFromLocation($dude->Location);
        if ($deedId !== null) {
            $this->applyDeedControlCheck($deedId);
        }
    }

    /**
     * Clear temporary influence on a Dude, rebuild ModifiedInfluence (queuing
     * EventCardInfluenceChanged), sync World RAM, and re-evaluate deed control
     * if at a deed seat.
     */
    public function clearTurnInfluenceOnDude(Dude $dude, int $sourceId = 0): int
    {
        if ($dude->TurnInfluence === 0) {
            return 0;
        }

        // WHY: Zero TurnInfluence without pre-mutating ModifiedInfluence so
        // refreshDudeAttachmentBonuses sees the previous → new delta and queues
        // EventCardInfluenceChanged for Nightfall expiry (same as TurnBullets).
        $removed = $dude->TurnInfluence;
        $dude->TurnInfluence = 0;
        $this->refreshDudeAttachmentBonuses($dude, $sourceId);
        if (isset($this->world)) {
            $this->world->addCardToWorld($dude);
        }

        $deedId = $this->parseDeedIdFromLocation($dude->Location);
        if ($deedId !== null) {
            $this->applyDeedControlCheck($deedId);
        }

        return $removed;
    }

    /**
     * Tell clients a Dude's temporary influence ended at Nightfall. Repaints the
     * Dude influence badge and the controller's panel Influence total.
     */
    public function notifyDudeTurnInfluenceEnded(Dude $dude): void
    {
        $playerId = (int) $dude->ControllerId;
        // WHY message, not dudeInfluenceChanged: refresh already drained
        // EventCardInfluenceChanged and EventHub sent the badge notify. This line
        // is the Nightfall log only (same split as notifyDudeTurnBulletsEnded).
        $this->notifyAllPlayers(
            'message',
            clienttranslate('${dude_inject_code}\'s temporary influence ends'),
            [
                'player_id' => $playerId,
                'player_name' => $this->getPlayerNameById($playerId),
                'dude_inject_code' => $dude->getInjectCode(),
                'card_id' => $dude->Id,
                'dude' => $dude->getPropertyArray($this),
            ]
        );
    }

    /**
     * Nightfall: end every "until the end of the turn" influence modifier this player's
     * Dudes hold (DT2e §4.7 / §6).
     */
    public function endTurnInfluenceForPlayer(int $playerId): void
    {
        foreach ($this->getInPlayDudesForPlayer($playerId) as $dude) {
            if ($dude->TurnInfluence === 0) {
                continue;
            }
            $this->clearTurnInfluenceOnDude($dude, 0);
            $this->notifyDudeTurnInfluenceEnded($dude);
        }
    }

    /**
     * Grant temporary bullets (+ or -) that last until end of turn (Nightfall), e.g.
     * Noon abilities like Charlie's Place (_24116). Rebuilds ModifiedBullets, syncs
     * World RAM, and re-evaluates deed control if standing at a deed seat (Rowdy /
     * bullets-for-control dudes).
     */
    public function addTurnBulletsToDude(Dude $dude, int $amount, int $sourceId = 0): void
    {
        if ($amount === 0) {
            return;
        }

        $dude->TurnBullets += $amount;
        $this->refreshDudeAttachmentBonuses($dude, $sourceId);
        if (isset($this->world)) {
            $this->world->addCardToWorld($dude);
        }

        $deedId = $this->parseDeedIdFromLocation($dude->Location);
        if ($deedId !== null) {
            $this->applyDeedControlCheck($deedId);
        }
    }

    /**
     * Clear temporary bullets on a Dude, rebuild ModifiedBullets, sync World RAM,
     * and re-evaluate deed control if at a deed seat.
     */
    public function clearTurnBulletsOnDude(Dude $dude, int $sourceId = 0): int
    {
        if ($dude->TurnBullets === 0) {
            return 0;
        }

        // WHY: Zero TurnBullets without pre-mutating ModifiedBullets so
        // refreshDudeAttachmentBonuses sees the previous → new delta and queues
        // EventCardBulletsChanged for Nightfall expiry.
        $removed = $dude->TurnBullets;
        $dude->TurnBullets = 0;
        \Bga\Games\doomtown\cards\dt2\actions\Action_24116::clearConditions24116($this, $dude);
        $this->refreshDudeAttachmentBonuses($dude, $sourceId);
        if (isset($this->world)) {
            $this->world->addCardToWorld($dude);
        }

        $deedId = $this->parseDeedIdFromLocation($dude->Location);
        if ($deedId !== null) {
            $this->applyDeedControlCheck($deedId);
        }

        return $removed;
    }

    /**
     * Grant temporary bullets (+ or -) that last until the end of the current shootout
     * (e.g. Pinned Down _24236). Rebuilds ModifiedBullets, syncs World RAM, and
     * re-evaluates deed control if standing at a deed seat.
     */
    public function addShootoutBulletsToDude(Dude $dude, int $amount, int $sourceId = 0): void
    {
        if ($amount === 0) {
            return;
        }

        $dude->ShootoutBullets += $amount;
        $this->refreshDudeAttachmentBonuses($dude, $sourceId);
        if (isset($this->world)) {
            $this->world->addCardToWorld($dude);
        }

        $deedId = $this->parseDeedIdFromLocation($dude->Location);
        if ($deedId !== null) {
            $this->applyDeedControlCheck($deedId);
        }
    }

    /**
     * Clear shootout-duration bullet modifiers on a Dude, rebuild ModifiedBullets,
     * sync World RAM, and re-evaluate deed control if at a deed seat.
     */
    public function clearShootoutBulletsOnDude(Dude $dude, int $sourceId = 0): int
    {
        if ($dude->ShootoutBullets === 0) {
            return 0;
        }

        $removed = $dude->ShootoutBullets;
        $dude->ShootoutBullets = 0;
        $this->refreshDudeAttachmentBonuses($dude, $sourceId);
        if (isset($this->world)) {
            $this->world->addCardToWorld($dude);
        }

        $deedId = $this->parseDeedIdFromLocation($dude->Location);
        if ($deedId !== null) {
            $this->applyDeedControlCheck($deedId);
        }

        return $removed;
    }

    /**
     * Tell clients a Dude's temporary bullets ended at Nightfall. Repaints the
     * Dude bullets badge.
     */
    public function notifyDudeTurnBulletsEnded(Dude $dude): void
    {
        $playerId = (int) $dude->ControllerId;
        // WHY message, not dudeBulletsChanged: refresh already drained EventCardBulletsChanged
        // and EventHub sent the badge notify. This line is the Nightfall log only.
        $this->notifyAllPlayers(
            'message',
            clienttranslate('${dude_inject_code}\'s temporary bullets end'),
            [
                'player_id' => $playerId,
                'player_name' => $this->getPlayerNameById($playerId),
                'dude_inject_code' => $dude->getInjectCode(),
                'card_id' => $dude->Id,
                'dude' => $dude->getPropertyArray($this),
            ]
        );
    }

    /**
     * Nightfall: end every "until the end of the turn" bullet modifier this player's
     * Dudes hold (DT2e §4.7 / §6).
     */
    public function endTurnBulletsForPlayer(int $playerId): void
    {
        foreach ($this->getInPlayDudesForPlayer($playerId) as $dude) {
            if ($dude->TurnBullets === 0) {
                continue;
            }
            $this->clearTurnBulletsOnDude($dude, 0);
            $this->notifyDudeTurnBulletsEnded($dude);
        }
    }

    /**
     * Add temporary bullets lasting until Noon next turn (e.g. Belligerence _24223).
     * Persists, refreshes ModifiedBullets, queues EventCardBulletsChanged, syncs World.
     */
    public function addNextNoonBulletsToDude(Dude $dude, int $amount, int $sourceId = 0): void
    {
        if ($amount === 0) {
            return;
        }
        $dude->NextNoonBullets += $amount;
        $this->refreshDudeAttachmentBonuses($dude, $sourceId);
        if (isset($this->world)) {
            $this->world->addCardToWorld($dude);
        }
    }

    /**
     * Ask attached cards whether an ability may reduce $dude's influence.
     *
     * WHY eventCheck (7s EventCardMoving): Fancy New Hat _24179 vetoes by throwing.
     * Call this before boot / mutate so the UserException reaches the acting player.
     * queueEvent would swallow the throw. Traits and Nightfall expiry skip this.
     */
    public function eventCheckAbilityInfluenceReduction(Dude $dude, int $sourceId, int $amount): void
    {
        if ($amount <= 0 || !isset($this->world)) {
            return;
        }

        $abilityControllerId = 0;
        if ($sourceId > 0) {
            $source = $this->getCardObjectFromDb($sourceId);
            if ($source !== null) {
                $abilityControllerId = (int) $source->ControllerId;
            }
        }

        $this->world->buildWorld();
        $this->world->eventCheck(EventFactory::createCardInfluenceReducingEvent(
            $dude->Id,
            (int) $dude->ControllerId,
            $abilityControllerId,
            $sourceId,
            $amount
        ));
    }

    /**
     * Add temporary influence lasting until Noon next turn (e.g. Belligerence _24223).
     * Persists, refreshes ModifiedInfluence, queues EventCardInfluenceChanged, syncs World.
     */
    public function addNextNoonInfluenceToDude(Dude $dude, int $amount, int $sourceId = 0): void
    {
        if ($amount === 0) {
            return;
        }
        if ($amount < 0) {
            $this->eventCheckAbilityInfluenceReduction($dude, $sourceId, -$amount);
        }
        $dude->NextNoonInfluence += $amount;
        $this->refreshDudeAttachmentBonuses($dude, $sourceId);
        if (isset($this->world)) {
            $this->world->addCardToWorld($dude);
        }
    }

    /**
     * High Noon begin: end every "until Noon next turn" bullet/influence modifier
     * across all players' in-play Dudes (e.g. Belligerence _24223).
     */
    public function endNextNoonBonusesForAllPlayers(): void
    {
        foreach ($this->getAllInPlayDudes() as $dude) {
            if ($dude->NextNoonBullets === 0 && $dude->NextNoonInfluence === 0) {
                continue;
            }
            $dude->NextNoonBullets = 0;
            $dude->NextNoonInfluence = 0;
            $this->refreshDudeAttachmentBonuses($dude, 0);
            if (isset($this->world)) {
                $this->world->addCardToWorld($dude);
            }

            $controllerId = (int) $dude->ControllerId;
            // WHY message: refresh already drained EventCardInfluenceChanged and
            // EventHub sent dudeInfluenceChanged for the badge.
            $this->notifyAllPlayers(
                'message',
                clienttranslate('${dude_inject_code}\'s until-Noon bonus ends'),
                [
                    'player_id' => $controllerId,
                    'player_name' => $this->getPlayerNameById($controllerId),
                    'dude_inject_code' => $dude->getInjectCode(),
                    'card_id' => $dude->Id,
                    'dude' => $dude->getPropertyArray($this),
                ]
            );
        }
    }

    public function parseDeedIdFromLocation(string $location): ?int
    {
        if (preg_match('/^Deed-(\d+)$/', $location, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    public function isHomeLocation(string $location): bool
    {
        return str_starts_with($location, 'Home-');
    }

    public function parseHomePlayerId(string $location): ?int
    {
        if (preg_match('/^Home-(\d+)$/', $location, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    public function isTownSquareLocation(string $location): bool
    {
        return $location === Game::LOCATION_TOWN_SQUARE;
    }

    /**
     * Whether $location is an in-play deed seat (Deed-{id}) whose deed is Out of Town.
     */
    public function isOutOfTownDeedLocation(string $location): bool
    {
        $deedId = $this->parseDeedIdFromLocation($location);
        if ($deedId === null) {
            return false;
        }
        $deed = $this->getCardObjectFromDb($deedId);
        if (!$deed instanceof Deed) {
            return false;
        }

        return str_starts_with($deed->Location, 'OutOfTown-');
    }

    public function isInTownDeedLocation(string $location): bool
    {
        $deedId = $this->parseDeedIdFromLocation($location);
        if ($deedId === null) {
            return false;
        }
        $deed = $this->getCardObjectFromDb($deedId);
        if (!$deed instanceof Deed) {
            return false;
        }

        return !str_starts_with($deed->Location, 'OutOfTown-');
    }

    /**
     * Every legal Noon-move destination / dude seat currently in play.
     *
     * @return list<string>
     */
    public function getAllPlayLocations(): array
    {
        $locations = [Game::LOCATION_TOWN_SQUARE];
        foreach (array_keys($this->loadPlayersBasicInfos()) as $playerId) {
            $locations[] = $this->getPlayerHomeName((int) $playerId);
        }
        foreach ($this->getAllInPlayDeeds() as $deed) {
            $locations[] = $this->getDeedLocationName($deed->Id);
        }

        return $locations;
    }

    /**
     * @return list<Deed>
     */
    public function getAllInPlayDeeds(): array
    {
        $deeds = [];
        $players = $this->loadPlayersBasicInfos();
        foreach (array_keys($players) as $playerId) {
            $playerId = (int) $playerId;
            foreach (
                [
                    $this->getPlayerStreetLeftName($playerId),
                    $this->getPlayerStreetRightName($playerId),
                    $this->getPlayerOutOfTownName($playerId),
                ] as $location
            ) {
                foreach ($this->cards->getCardsInLocation($location) as $row) {
                    $card = $this->getCardObjectFromDb((int) $row['id']);
                    if ($card instanceof Deed) {
                        $deeds[] = $card;
                    }
                }
            }
        }

        return $deeds;
    }

    /**
     * All Dudes currently at a play location (any controller).
     *
     * @return list<Dude>
     */
    public function getAllInPlayDudes(): array
    {
        $dudes = [];
        foreach ($this->getAllPlayLocations() as $location) {
            foreach ($this->cards->getCardsInLocation($location) as $row) {
                $card = $this->getCardObjectFromDb((int) $row['id']);
                if ($card instanceof Dude) {
                    $dudes[] = $card;
                }
            }
        }

        return $dudes;
    }

    /**
     * Highest numeric rating for a skill keyword across every Dude in play (any controller).
     * A bare keyword with no number counts as 0; no in-play Dude with the skill → 0.
     * Bobo (_24045) "highest Huckster skill rating in play".
     */
    public function getHighestSkillRatingInPlay(string $skill): int
    {
        $highest = 0;
        foreach ($this->getAllInPlayDudes() as $dude) {
            $rating = $dude->getKeywordRating($skill);
            if ($rating !== null && $rating > $highest) {
                $highest = $rating;
            }
        }

        return $highest;
    }

    /**
     * Re-fold continuous bullet bonus on every in-play Dude whose text reads the board
     * (Bobo _24045). Called from moveCard when a Dude enters or leaves play.
     *
     * WHY dirty-check against AppliedAbilityBulletBonus: refresh writes the DB and queues
     * events, so only dudes whose computed bonus actually moved should pay that cost.
     * WHY use $movedCard in place of its fresh DB copy: the moveCard caller still holds that
     * object and will write it again later; a stale copy would wipe the bonus.
     * WHY addCardToWorld for other dudes: World RAM must not flush an old bullet total.
     */
    public function refreshInPlayAbilityBulletBonuses(Dude $movedCard): void
    {
        foreach ($this->getAllInPlayDudes() as $dude) {
            if ($dude->Id === $movedCard->Id) {
                $dude = $movedCard;
            }
            if ($dude->getAbilityBulletBonus($this) === $dude->AppliedAbilityBulletBonus) {
                continue;
            }
            $this->refreshDudeAttachmentBonuses($dude, $movedCard->Id);
            if (isset($this->world) && $dude !== $movedCard) {
                $this->world->addCardToWorld($dude);
            }
        }
    }

    /**
     * Unbooted Dudes this player controls that can take a Noon Move Your Dude play
     * (must also have at least one other play location to move to).
     *
     * @return list<Dude>
     */
    public function getMovableDudesForPlayer(int $playerId): array
    {
        $movable = [];
        foreach ($this->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId !== $playerId) {
                continue;
            }
            if ($dude->Booted) {
                continue;
            }
            if (!$this->isValidPlayLocation($dude->Location)) {
                continue;
            }
            // WHY: No destination ⇒ not a legal Noon move (button must stay hidden).
            if ($this->getNoonMoveDestinations($dude, $playerId) === []) {
                continue;
            }
            $movable[] = $dude;
        }

        return $movable;
    }

    /**
     * DT2e adjacency (p.10–11): street neighbors; Town Square ↔ all homes and
     * in-town deeds; Out of Town ↔ nothing.
     */
    public function areLocationsAdjacent(string $a, string $b): bool
    {
        if ($a === $b || $a === '' || $b === '') {
            return false;
        }
        if ($this->isOutOfTownDeedLocation($a) || $this->isOutOfTownDeedLocation($b)) {
            return false;
        }

        if ($this->isTownSquareLocation($a)) {
            return $this->isHomeLocation($b) || $this->isInTownDeedLocation($b);
        }
        if ($this->isTownSquareLocation($b)) {
            return $this->isHomeLocation($a) || $this->isInTownDeedLocation($a);
        }

        foreach (array_keys($this->loadPlayersBasicInfos()) as $playerId) {
            $sequence = $this->getStreetLocationSequence((int) $playerId);
            $indexA = array_search($a, $sequence, true);
            $indexB = array_search($b, $sequence, true);
            if ($indexA === false || $indexB === false) {
                continue;
            }
            if (abs((int) $indexA - (int) $indexB) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Leftmost deed → … → Home → … → rightmost deed for one player's street.
     * Order-1 deeds sit next to Home (built first / innermost).
     *
     * @return list<string>
     */
    public function getStreetLocationSequence(int $playerId): array
    {
        $left = $this->getOrderedDeedLocationsOnStreet(
            $this->getPlayerStreetLeftName($playerId),
            true
        );
        $right = $this->getOrderedDeedLocationsOnStreet(
            $this->getPlayerStreetRightName($playerId),
            false
        );

        return array_merge($left, [$this->getPlayerHomeName($playerId)], $right);
    }

    /**
     * @return list<string> Deed-{id} keys ordered along the street
     */
    protected function getOrderedDeedLocationsOnStreet(string $streetLocation, bool $outerFirst): array
    {
        $byOrder = [];
        foreach ($this->cards->getCardsInLocation($streetLocation) as $row) {
            $card = $this->getCardObjectFromDb((int) $row['id']);
            if (!$card instanceof Deed) {
                continue;
            }
            $order = (int) ($row['location_arg'] ?? 0);
            $byOrder[$order] = $this->getDeedLocationName($card->Id);
        }
        ksort($byOrder, SORT_NUMERIC);
        $ordered = array_values($byOrder);
        // Left side: higher order is farther from home (outer). Right: lower is inner.
        if ($outerFirst) {
            return array_reverse($ordered);
        }

        return $ordered;
    }

    /**
     * DT2e 4.6: Noon Move Your Dude boots by default; free (no boot) only when
     * leaving your home to an adjacent location, or leaving Town Square to an
     * adjacent location that is not your own home. Exceptions never un-require
     * an already-booted dude (caller must reject booted movers).
     */
    public function doesNoonMoveBoot(string $from, string $to, int $playerId): bool
    {
        $home = $this->getPlayerHomeName($playerId);

        if ($from === $home && $this->areLocationsAdjacent($from, $to)) {
            return false;
        }

        if (
            $from === Game::LOCATION_TOWN_SQUARE
            && $to !== $home
            && $this->areLocationsAdjacent($from, $to)
        ) {
            return false;
        }

        return true;
    }

    /**
     * Destinations for a Noon Move Your Dude (any other play location).
     *
     * @return list<array{location: string, willBoot: bool, deedId: int|null, label: string}>
     */
    public function getNoonMoveDestinations(Dude $dude, int $playerId): array
    {
        $from = $dude->Location;
        $destinations = [];
        foreach ($this->getAllPlayLocations() as $location) {
            if ($location === $from) {
                continue;
            }
            $destinations[] = [
                'location' => $location,
                'willBoot' => $this->doesNoonMoveBoot($from, $location, $playerId),
                'deedId' => $this->parseDeedIdFromLocation($location),
                'label' => $this->getPlayLocationLabel($location, $playerId),
            ];
        }

        return $destinations;
    }

    /**
     * Player-facing location label (translated string for notify / args i18n).
     * Viewer-relative for personal choices (Noon move destinations, etc.).
     */
    public function getPlayLocationLabel(string $location, int $viewerPlayerId): string
    {
        if ($this->isTownSquareLocation($location)) {
            return clienttranslate('Town Square');
        }

        $homeOwner = $this->parseHomePlayerId($location);
        if ($homeOwner !== null) {
            if ($homeOwner === $viewerPlayerId) {
                return clienttranslate('your home');
            }

            return clienttranslate("an opponent's home");
        }

        $deedId = $this->parseDeedIdFromLocation($location);
        if ($deedId !== null) {
            $deed = $this->getCardObjectFromDb($deedId);
            if ($deed instanceof Deed) {
                return $deed->Title;
            }
        }

        return $location;
    }

    /**
     * Shared-table location copy (shootout panel / public logs).
     * Homes name the owner — not viewer-relative "your/opponent's home".
     *
     * @return array{label: string, homePlayerId: int, homePlayerName: string}
     */
    public function describePublicPlayLocation(string $location): array
    {
        if ($this->isTownSquareLocation($location)) {
            return [
                'label' => clienttranslate('Town Square'),
                'homePlayerId' => 0,
                'homePlayerName' => '',
            ];
        }

        $homeOwner = $this->parseHomePlayerId($location);
        if ($homeOwner !== null) {
            $players = $this->loadPlayersBasicInfos();

            return [
                // WHY: Panel/log are shared — "an opponent's home" is viewer-relative noise.
                'label' => clienttranslate('${player_name}\'s home'),
                'homePlayerId' => $homeOwner,
                'homePlayerName' => (string) ($players[$homeOwner]['player_name'] ?? ''),
            ];
        }

        $deedId = $this->parseDeedIdFromLocation($location);
        if ($deedId !== null) {
            $deed = $this->getCardObjectFromDb($deedId);
            if ($deed instanceof Deed) {
                return [
                    'label' => $deed->Title,
                    'homePlayerId' => 0,
                    'homePlayerName' => '',
                ];
            }
        }

        return [
            'label' => $location,
            'homePlayerId' => 0,
            'homePlayerName' => '',
        ];
    }

    /**
     * ${location} notify arg: plain string, or nested log/args when naming a home.
     *
     * @return string|array{log: string, args: array{player_name: string}}
     */
    public function getPublicPlayLocationNotifyArg(string $location): string|array
    {
        $desc = $this->describePublicPlayLocation($location);
        if ($desc['homePlayerId'] > 0) {
            return [
                'log' => $desc['label'],
                'args' => [
                    'player_name' => $desc['homePlayerName'],
                ],
            ];
        }

        return $desc['label'];
    }

    public function isValidPlayLocation(string $location): bool
    {
        return in_array($location, $this->getAllPlayLocations(), true);
    }

    /**
     * Printed keyword or temporary Condition — control is contested with bullets.
     */
    public function isDeedRowdy(Deed $deed): bool
    {
        return $deed->hasKeyword('Rowdy') || $deed->hasCondition(Game::ROWDY_CONDITION);
    }

    /**
     * Sum of ModifiedInfluence on each player's Dudes at a deed seat.
     *
     * @return array<int, int> playerId => influence
     */
    public function getInfluenceTotalsAtDeed(int $deedId): array
    {
        return $this->getControlContestTotalsAtDeed($deedId, false);
    }

    /**
     * Sum of the control-contest metric at a deed (influence, or bullets when Rowdy).
     * Per-dude overrides (Rattler _24094) can contribute bullets even on a non-Rowdy deed.
     *
     * @return array<int, int> playerId => total
     */
    public function getControlContestTotalsAtDeed(int $deedId, ?bool $useBullets = null): array
    {
        if ($useBullets === null) {
            $deed = $this->getCardObjectFromDb($deedId);
            $useBullets = $deed instanceof Deed && $this->isDeedRowdy($deed);
        }

        $totals = [];
        $location = $this->getDeedLocationName($deedId);
        foreach ($this->cards->getCardsInLocation($location) as $row) {
            $card = $this->getCardObjectFromDb((int) $row['id']);
            if (!$card instanceof Dude) {
                continue;
            }
            $playerId = (int) $card->ControllerId;
            if ($playerId <= 0) {
                continue;
            }
            // WHY per-dude: Rattler uses bullets for his own contribution without Rowdy-ing
            // the deed; other dudes at a normal deed still add influence.
            $amount = ($useBullets || $card->contributesBulletsToDeedControl())
                ? (int) $card->ModifiedBullets
                : (int) $card->ModifiedInfluence;
            $totals[$playerId] = ($totals[$playerId] ?? 0) + $amount;
        }

        return $totals;
    }

    /**
     * DT2e: highest influence at a deed controls it (bullets when Rowdy).
     * Tie or zero contest total → owner.
     */
    public function resolveDeedControllerId(Deed $deed): int
    {
        $ownerId = (int) $deed->OwnerId;
        $totals = $this->getControlContestTotalsAtDeed($deed->Id);
        $max = $totals === [] ? 0 : max($totals);
        // WHY: Zero contest (empty or all-zero) always leaves control with the owner.
        if ($max <= 0) {
            return $ownerId;
        }

        $leaders = [];
        foreach ($totals as $playerId => $amount) {
            if ($amount === $max) {
                $leaders[] = (int) $playerId;
            }
        }
        if (count($leaders) !== 1) {
            return $ownerId;
        }

        return $leaders[0];
    }

    /**
     * Recompute controller for a deed; notify + panel Control when it changes.
     *
     * @return bool true when ControllerId changed
     */
    public function applyDeedControlCheck(int $deedId): bool
    {
        $deed = $this->getCardObjectFromDb($deedId);
        if (!$deed instanceof Deed) {
            return false;
        }

        $previousControllerId = (int) $deed->ControllerId;
        $newControllerId = $this->resolveDeedControllerId($deed);
        if ($newControllerId === $previousControllerId) {
            return false;
        }

        $deed->ControllerId = $newControllerId;
        $deed->IsUpdated = true;
        $this->updateCardObjectInDb($deed);

        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$newControllerId]['player_name'] ?? '';
        $props = $deed->getPropertyArray($this);
        if (str_starts_with($deed->Location, 'OutOfTown-')) {
            $props['streetSide'] = 'outOfTown';
        } elseif (str_starts_with($deed->Location, 'StreetLeft-')) {
            $props['streetSide'] = 'left';
        } elseif (str_starts_with($deed->Location, 'StreetRight-')) {
            $props['streetSide'] = 'right';
        }

        $controlByPlayer = [];
        foreach (array_unique([$previousControllerId, $newControllerId]) as $pid) {
            if ($pid > 0) {
                $controlByPlayer[(string) $pid] = $this->getTotalControlForPlayer($pid);
            }
        }

        $this->notifyAllPlayers(
            'deedControlChanged',
            clienttranslate('${player_name} takes control of ${deed_inject_code}'),
            [
                'player_id' => $newControllerId,
                'player_name' => $playerName,
                'deed_id' => $deed->Id,
                'deed_inject_code' => $deed->getInjectCode(),
                'previous_controller_id' => $previousControllerId,
                'controller_id' => $newControllerId,
                'deed' => $props,
                'control_by_player' => $controlByPlayer,
            ]
        );

        // WHY: Controller-dependent continuous production (Long Strides Ranch _24117)
        // and deed cost modifiers (Sherman Mortgage _24124) must recompute on flip.
        $this->refreshDeedAbilityProduction($deed, $deedId);
        $this->notifyAllPlayersHandCostsChanged();
        // WHY: Hustings (_24110) keys off this deed's ControllerId. A flip changes
        // which home dudes take −1 influence.
        $this->refreshAllInPlayDudeAttachmentBonuses($deedId);

        return true;
    }

    /**
     * After a Dude leaves/enters locations, refresh control on any involved deeds.
     */
    public function refreshDeedControlAfterMove(string $fromLocation, string $toLocation): void
    {
        $deedIds = [];
        foreach ([$fromLocation, $toLocation] as $location) {
            $deedId = $this->parseDeedIdFromLocation($location);
            if ($deedId !== null) {
                $deedIds[$deedId] = $deedId;
            }
        }
        foreach ($deedIds as $deedId) {
            $this->applyDeedControlCheck($deedId);
        }
    }

    /**
     * How many other in-play deeds (not $self) print the given keyword (e.g. Ranch).
     */
    public function countOtherInPlayDeedsWithKeyword(Deed $self, string $keyword): int
    {
        $count = 0;
        foreach ($this->getAllInPlayDeeds() as $deed) {
            if ((int) $deed->Id === (int) $self->Id) {
                continue;
            }
            if ($deed->hasKeyword($keyword)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Location value bonus for a Dude at a deed seat (Cattle Market _24122 +3).
     * Homes / Town Square contribute 0.
     */
    public function getLocationValueBonusForDude(Dude $dude): int
    {
        $deedId = $this->parseDeedIdFromLocation($dude->Location);
        if ($deedId === null) {
            return 0;
        }
        $deed = $this->getCardObjectFromDb($deedId);
        if (!$deed instanceof Deed) {
            return 0;
        }

        return $deed->getValueBonusForDudesHere();
    }

    /**
     * Fold the current seat's value bonus into Dude::ModifiedValue and persist.
     *
     * WHY here (not only lazy getInPlayValue): moves must leave ModifiedValue correct
     * in the DB so grit / reconnect / later readers do not depend on a hover pass.
     * Fired from moveCard — same choke as TurnControl / bullets-for-control.
     *
     * On delta: queues EventCardValueChanged and drains (skipTransitions) so EventHub
     * can send cardValueChanged for Tippy Current Value without waiting on a phase hub.
     *
     * @return bool true when ModifiedValue or AppliedLocationValueBonus changed
     */
    public function refreshDudeLocationValue(Dude $dude, int $sourceId = 0): bool
    {
        $previousValue = (int) $dude->ModifiedValue;
        $previousBonus = (int) $dude->AppliedLocationValueBonus;
        $previousSourceId = (int) $dude->AppliedLocationValueSourceId;

        $deedId = $this->isDiscardOrBootHillLocation($dude->Location)
            ? null
            : $this->parseDeedIdFromLocation($dude->Location);
        $bonus = $deedId === null ? 0 : $this->getLocationValueBonusForDude($dude);
        $newSourceId = ($bonus !== 0 && $deedId !== null) ? $deedId : 0;

        $dude->applyLocationValueBonus($bonus, $newSourceId);

        if ((int) $dude->ModifiedValue === $previousValue
            && (int) $dude->AppliedLocationValueBonus === $previousBonus
        ) {
            return false;
        }

        // WHY log source: gain credits the new deed; loss credits the deed that had been
        // granting (seat already changed). Explicit $sourceId from callers wins.
        $logSourceId = $sourceId;
        if ($logSourceId <= 0) {
            if ($bonus > $previousBonus) {
                $logSourceId = $newSourceId;
            } elseif ($bonus < $previousBonus) {
                $logSourceId = $previousSourceId;
            } else {
                $logSourceId = $newSourceId > 0 ? $newSourceId : $previousSourceId;
            }
        }

        $this->commitCardValueChange($dude, $previousValue, $logSourceId);

        return true;
    }

    /**
     * After mutating a card's ModifiedValue (caller mutates first): persist, sync World,
     * queue EventCardValueChanged when the amount changed, and drain so hub notifies.
     *
     * WHY central: location refresh / future ±value effects must not hand-roll persist
     * + skip the event (cards cannot react; hover would stay stale).
     */
    public function commitCardValueChange(Card $card, int $previousModifiedValue, int $sourceId = 0): void
    {
        $this->updateCardObjectInDb($card);

        if (isset($this->world)) {
            // WHY buildWorld first: otherwise a later getCardById rebuilds RAM from the DB
            // and drops this instance (same wipe trap as setBountyOnDude / BonusControl).
            $this->world->buildWorld();
            $this->world->addCardToWorld($card);
        }

        $value = (int) $card->ModifiedValue;
        if ($previousModifiedValue === $value) {
            return;
        }

        if (!isset($this->world)) {
            return;
        }

        // Skip leave-play / hand — hover node is gone or never showed Current Value.
        if ($this->isDiscardOrBootHillLocation($card->Location)
            || str_starts_with($card->Location, 'Hand-')
        ) {
            return;
        }

        $this->world->queueEvent(EventFactory::createCardValueChangedEvent(
            $card->Id,
            (int) $card->ControllerId,
            $previousModifiedValue,
            $value,
            $sourceId
        ));
        // WHY drain here: moveCard / grit readers do not always hit a later runEvents;
        // hub must send cardValueChanged before the next client paint.
        $this->world->runEvents(true);
    }

    /**
     * Rebuild one deed's ModifiedControl from printed Control + ability bonus
     * + timed modifiers (The Orphanage _24111).
     * Queues EventCardControlChanged on delta; optionally notifies via the deed hook.
     *
     * @return bool true when ModifiedControl changed
     */
    public function refreshDeedAbilityControl(
        Deed $deed,
        int $sourceId = 0,
        bool $notify = true
    ): bool {
        // Skip leave-play / hand — only street / OoT deeds get continuous CP.
        if ($this->isDiscardOrBootHillLocation($deed->Location)
            || str_starts_with($deed->Location, 'Hand-')
        ) {
            return false;
        }

        $previous = (int) $deed->ModifiedControl;
        $oldBonus = (int) $deed->AppliedAbilityControlBonus;
        $newBonus = $deed->getAbilityControlBonus($this);
        // WHY timed fold here: a later Ranch enter/leave rebuild must keep Orphanage −1.
        $newModified = max(0, (int) $deed->Control + $newBonus + $deed->getTimedControlModifier());

        if ($newModified === $previous && $newBonus === $oldBonus) {
            return false;
        }

        $deed->ModifiedControl = $newModified;
        $deed->AppliedAbilityControlBonus = $newBonus;
        $this->commitCardControlChange($deed, $previous, $sourceId);

        if ($notify && $newBonus !== $oldBonus) {
            // Re-read after commit so World / DB copies match what the notify ships.
            $fresh = $this->getCardObjectFromDb($deed->Id);
            if ($fresh instanceof Deed) {
                $fresh->notifyAbilityControlBonusChanged($this, $oldBonus, $newBonus);
            }
        }

        return $previous !== $newModified;
    }

    /**
     * Recompute continuous ability CP on every in-play deed (Ranch enter/leave edges).
     *
     * @param int|null $skipNotifyDeedId when set, that deed still refreshes but skips
     *        its ability-CP notify (e.g. freshly built deed already covered by playDeed).
     */
    public function refreshAllDeedAbilityControl(
        int $sourceId = 0,
        ?int $skipNotifyDeedId = null
    ): void {
        foreach ($this->getAllInPlayDeeds() as $deed) {
            $notify = $skipNotifyDeedId === null || (int) $deed->Id !== $skipNotifyDeedId;
            $this->refreshDeedAbilityControl($deed, $sourceId, $notify);
        }
    }

    /**
     * In-play Dudes controlled by $playerId with the Mad Scientist skill.
     *
     * DT2e p. 29:
     * - Normal Noon inventing ("Inventing Gadgets"): pass $requireControlledLocation = true
     *   (unbooted Mad Scientist at a location you control).
     * - Inventing via card effect ("Inventing via Card Effect"): default
     *   $requireControlledLocation = false — the inventor can be at any location allowed by
     *   the card and does NOT need to control that location. Pass $allowedLocations when a
     *   card restricts the location (e.g. "at this location"), or $requireUnbooted = false
     *   when a card explicitly says "without booting".
     *
     * @param list<string>|null $allowedLocations Optional whitelist of play locations allowed by the card.
     * @return list<Dude>
     */
    public function getEligibleMadScientistsForPlayer(
        int $playerId,
        bool $requireControlledLocation = false,
        ?array $allowedLocations = null,
        bool $requireUnbooted = true
    ): array {
        $eligible = [];
        foreach ($this->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId !== $playerId) {
                continue;
            }
            if ($requireUnbooted && $dude->Booted) {
                continue;
            }
            if ($dude->getKeywordRating('Mad Scientist') === null) {
                continue;
            }
            if ($allowedLocations !== null && !in_array($dude->Location, $allowedLocations, true)) {
                continue;
            }
            if ($requireControlledLocation && !$this->playerControlsLocation($playerId, $dude->Location)) {
                continue;
            }
            $eligible[] = $dude;
        }

        return $eligible;
    }

    /**
     * Count in-play attachments (attached to in-play Dudes) controlled by $playerId
     * that carry $keyword (e.g. 'Horse' for Long Strides Ranch _24117).
     */
    public function countInPlayAttachmentsWithKeywordForPlayer(
        int $playerId,
        string $keyword
    ): int {
        if ($playerId <= 0) {
            return 0;
        }
        $count = 0;
        foreach ($this->getAllInPlayDudes() as $dude) {
            $attachLoc = $this->getDudeAttachmentLocationName($dude->Id);
            foreach ($this->cards->getCardsInLocation($attachLoc) as $row) {
                $att = $this->getCardObjectFromDb((int) $row['id']);
                if ($att !== null && (int) $att->ControllerId === $playerId && $att->hasKeyword($keyword)) {
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * Recompute continuous ability Production on a single in-play deed.
     *
     * @return bool true when ModifiedProduction changed
     */
    public function refreshDeedAbilityProduction(
        Deed $deed,
        int $sourceId = 0,
        bool $notify = true
    ): bool {
        if ($this->isDiscardOrBootHillLocation($deed->Location)
            || str_starts_with($deed->Location, 'Hand-')
        ) {
            return false;
        }

        $previous = (int) $deed->ModifiedProduction;
        $oldBonus = (int) $deed->AppliedAbilityProductionBonus;
        $newBonus = $deed->getAbilityProductionBonus($this);
        // WHY timed fold here: a later Horse attach rebuild must keep Orphanage +2.
        $newModified = (int) $deed->Production + $newBonus + $deed->getTimedProductionModifier();

        if ($newModified === $previous && $newBonus === $oldBonus) {
            return false;
        }

        $deed->ModifiedProduction = $newModified;
        $deed->AppliedAbilityProductionBonus = $newBonus;
        $this->commitCardProductionChange($deed, $previous, $sourceId);

        if ($notify && $newBonus !== $oldBonus) {
            $fresh = $this->getCardObjectFromDb($deed->Id);
            if ($fresh instanceof Deed) {
                $fresh->notifyAbilityProductionBonusChanged($this, $oldBonus, $newBonus);
            }
        }

        return $previous !== $newModified;
    }

    /**
     * Recompute continuous ability Production on every in-play deed.
     */
    public function refreshAllDeedAbilityProduction(
        int $sourceId = 0,
        ?int $skipNotifyDeedId = null
    ): void {
        foreach ($this->getAllInPlayDeeds() as $deed) {
            $notify = $skipNotifyDeedId === null || (int) $deed->Id !== $skipNotifyDeedId;
            $this->refreshDeedAbilityProduction($deed, $sourceId, $notify);
        }
    }

    /**
     * Sum of continuous deed influence modifiers that apply to $dude (Hustings _24110).
     */
    public function getDeedInfluenceBonusForDude(Dude $dude): int
    {
        $total = 0;
        foreach ($this->getAllInPlayDeeds() as $deed) {
            $total += $deed->getInfluenceBonusForDude($this, $dude);
        }

        return $total;
    }

    /**
     * Re-fold continuous bonuses on every in-play Dude (Hustings enter / leave / flip).
     *
     * WHY refresh every Dude: getInfluenceBonusForDude is a per-dude predicate
     * (controller, Booted, home). Dirty-checking AppliedDeedInfluenceBonus would
     * still need a rebuild to know the new value, and refresh already no-ops events
     * when ModifiedInfluence did not move.
     */
    public function refreshAllInPlayDudeAttachmentBonuses(int $sourceId = 0): void
    {
        foreach ($this->getAllInPlayDudes() as $dude) {
            $this->refreshDudeAttachmentBonuses($dude, $sourceId);
            if (isset($this->world)) {
                $this->world->addCardToWorld($dude);
            }
        }
    }

    /**
     * Persist a Dude's Booted flag and re-fold continuous bonuses.
     *
     * WHY a choke: many call / join / refuse paths write Booted without
     * EventCardBooted. Hustings (_24110) keys off unbooted-at-home, so every Dude
     * boot or unboot must rebuild ModifiedInfluence.
     */
    public function persistDudeBooted(Dude $dude, bool $booted, int $sourceId = 0): void
    {
        $dude->Booted = $booted;
        $dude->IsUpdated = true;
        $this->updateCardObjectInDb($dude);
        if ($dude->isInPlay()) {
            $this->refreshDudeAttachmentBonuses($dude, $sourceId > 0 ? $sourceId : $dude->Id);
            if (isset($this->world)) {
                $this->world->addCardToWorld($dude);
            }
            // WHY: Mount Moriah (_24120) overlay uses unbooted casters at the seat.
            // Booting the last caster there restores the printed spell cost.
            if (is_callable([$this, 'notifyAllPlayersHandCostsChanged'])) {
                $this->notifyAllPlayersHandCostsChanged();
            }
        }
    }

    /**
     * Game-log when a Dude's continuous deed influence total changes (Hustings).
     */
    public function notifyDudeDeedInfluenceBonusChanged(
        Dude $dude,
        int $oldBonus,
        int $newBonus,
        int $sourceId = 0
    ): void {
        if ($newBonus === $oldBonus) {
            return;
        }

        $source = $sourceId > 0 ? $this->getCardObjectFromDb($sourceId) : null;
        $sourceInject = ($source instanceof Deed) ? $source->getInjectCode() : '';
        $delta = $newBonus - $oldBonus;
        $args = [
            'dude_inject_code' => $dude->getInjectCode(),
            'delta' => $delta,
            'bonus' => $newBonus,
        ];
        if ($sourceInject !== '') {
            $args['source_inject_code'] = $sourceInject;
            $message = $newBonus < $oldBonus
                ? clienttranslate('${dude_inject_code} gets ${delta} influence from ${source_inject_code}')
                : clienttranslate('${dude_inject_code} no longer gets ${bonus} influence from ${source_inject_code}');
            if ($newBonus >= $oldBonus) {
                $args['bonus'] = $oldBonus;
            }
        } else {
            $message = $newBonus < $oldBonus
                ? clienttranslate('${dude_inject_code} gets ${delta} influence while unbooted at home')
                : clienttranslate('${dude_inject_code} influence restored');
        }

        $this->notifyAllPlayers('message', $message, $args);
    }
}
