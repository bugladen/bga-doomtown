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
 * Dude card type — bullets, influence, control, upkeep, and shooter rating.
 * Concrete dudes set printed values in their constructors.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards;

use Bga\Games\doomtown\Game;

abstract class Dude extends Card
{
    public int $Bullets = 0;
    public int $ModifiedBullets = 0;
    /**
     * Temporary bullet modifiers that end at Nightfall (DT2e §4.7: Noon abilities
     * last until end of the day, e.g. Charlie's Place _24116). Folded into
     * ModifiedBullets on refresh; never into printed Bullets.
     */
    public int $TurnBullets = 0;
    /**
     * Temporary bullet modifiers that last until Noon next turn (e.g. Belligerence _24223).
     * Survives Nightfall; cleared on EventHighNoonBegin. Folded into ModifiedBullets on refresh.
     */
    public int $NextNoonBullets = 0;
    /**
     * Temporary bullet modifiers that last until the end of the current shootout
     * (e.g. Pinned Down _24236 -3 bullets when chosen as shooter). Folded into
     * ModifiedBullets on refresh; cleared at shootout end and resetCard().
     */
    public int $ShootoutBullets = 0;
    public int $Influence = 0;
    public int $ModifiedInfluence = 0;
    /**
     * Temporary influence modifiers that end at Nightfall (DT2e §4.7: Noon abilities
     * last until end of the day, e.g. Yan Li's Tailoring _24112). Folded into
     * ModifiedInfluence on refresh; never into printed Influence.
     */
    public int $TurnInfluence = 0;
    /**
     * Temporary influence modifiers that last until Noon next turn (e.g. Belligerence _24223).
     * Survives Nightfall; cleared on EventHighNoonBegin. Folded into ModifiedInfluence on refresh.
     */
    public int $NextNoonInfluence = 0;
    public int $Control = 0;
    public int $ModifiedControl = 0;
    /**
     * Permanent control bonuses from card effects (Sloane Gang, jobs, etc.).
     * Printed Control stays unchanged; rebuild folds this into ModifiedControl.
     */
    public int $BonusControl = 0;
    /**
     * Temporary control points that end at Nightfall (until end of turn) and, when
     * TurnControlLocation is set, also when the Dude leaves that location (Lawrence
     * Blackwood _24081). Folded into ModifiedControl; never into printed Control.
     */
    public int $TurnControl = 0;
    /** Play location (e.g. Deed-12) that bounds TurnControl; '' = end of turn only. */
    public string $TurnControlLocation = '';
    public int $Upkeep = 0;
    public int $ModifiedUpkeep = 0;

    /** "Stud" or "Draw". */
    public string $Shooter = '';
    /** Effective board-seat bullet type after attached Goods ('Stud' or 'Draw'). */
    public string $ModifiedShooter = '';

    /** Ghost rock on this Dude from bounty (wanted while > 0). */
    public int $Bounty = 0;

    /**
     * Last influence / bullet ability bonuses folded into Modified* (Miranda _24082).
     * WHY persist: refresh must detect edges after clearTurnControl already dropped
     * ModifiedControl — comparing getAbility* before/after rebuild would miss the loss.
     */
    public int $AppliedAbilityInfluenceBonus = 0;
    public int $AppliedAbilityBulletBonus = 0;
    /**
     * Last continuous deed influence total folded into ModifiedInfluence (Hustings _24110).
     * WHY persist separately from AppliedAbilityInfluenceBonus: Miranda's While log must
     * not fire when a street deed changes this Dude's influence.
     */
    public int $AppliedDeedInfluenceBonus = 0;
    /**
     * Last location value bonus folded into ModifiedValue (Cattle Market _24122).
     * WHY persist: getInPlayValue must swap deed bonuses without re-deriving Kung Fu
     * from the keyword (KF lives in ModifiedValue via resetCard) and without double-add.
     */
    public int $AppliedLocationValueBonus = 0;
    /**
     * Deed instance that granted AppliedLocationValueBonus (0 when none).
     * WHY: leave-location clears the bonus after the Dude already left the seat —
     * keep the source id so EventCardValueChanged can log *why* (Cattle Market).
     */
    public int $AppliedLocationValueSourceId = 0;
    /**
     * Last attachment value bonus folded into ModifiedValue (e.g. La Quema _24145 +3).
     * WHY persist: swap goods value bonuses without double-add and without wiping
     * Rank+KF or AppliedLocationValueBonus.
     */
    public int $AppliedAttachmentValueBonus = 0;

    public function __construct()
    {
        parent::__construct();

        $this->Type = clienttranslate('Dude');
        $this->TypeCode = 'dude';
    }

    public function resetCard(): void
    {
        parent::resetCard();
        $this->TurnBullets = 0;
        $this->NextNoonBullets = 0;
        $this->ShootoutBullets = 0;
        $this->ModifiedBullets = $this->Bullets;
        $this->ModifiedShooter = $this->Shooter;
        $this->TurnInfluence = 0;
        $this->NextNoonInfluence = 0;
        $this->ModifiedInfluence = $this->Influence;
        // WHY: Control is printed-only; permanent bonuses live on BonusControl.
        // Temporary TurnControl never survives a reset (leaving play / fresh card).
        $this->TurnControl = 0;
        $this->TurnControlLocation = '';
        $this->ModifiedControl = max(0, $this->Control + $this->BonusControl);
        $this->ModifiedUpkeep = $this->Upkeep;
        $this->Bounty = 0;
        $this->AppliedAbilityInfluenceBonus = 0;
        $this->AppliedAbilityBulletBonus = 0;
        $this->AppliedDeedInfluenceBonus = 0;
        $this->AppliedLocationValueBonus = 0;
        $this->AppliedLocationValueSourceId = 0;
        $this->AppliedAttachmentValueBonus = 0;
        // WHY: Kung Fu adds to value while in play (DT2e) — fold into ModifiedValue here
        // so grit / readers never re-parse the keyword. Location bonuses fold later via
        // AppliedLocationValueBonus in refreshDudeLocationValue / getInPlayValue($game).
        $this->ModifiedValue = ($this->Rank ?? 0) + ($this->getKeywordRating('Kung Fu') ?? 0);
    }

    /**
     * Continuous card-text influence bonus (e.g. Miranda _24082 "While … has a control
     * point"; Erik _24070 "While … has a Mystical goods"). Folded into ModifiedInfluence
     * by refreshDudeAttachmentBonuses after control + goods so attachment rebuild
     * cannot wipe the While.
     *
     * WHY $game: some bonuses read attached goods or other board state, not just this
     * Dude's fields (same reason as getAbilityBulletBonus).
     */
    public function getAbilityInfluenceBonus(Game $game): int
    {
        return 0;
    }

    /**
     * Continuous card-text bullet bonus (e.g. Miranda _24082 "While … has at least 2
     * bounty"; Bobo _24045 "highest Huckster rating in play"). Folded into ModifiedBullets
     * by refreshDudeAttachmentBonuses.
     *
     * WHY $game: some bonuses read other dudes on the board, not just this Dude's fields.
     */
    public function getAbilityBulletBonus(Game $game): int
    {
        return 0;
    }

    /**
     * Continuous card-text Stud/Draw override (e.g. Erik _24070 "While … has a Melee
     * Weapon, he is a stud"). Folded into getDudeAttachmentBulletType after goods
     * Stud/Draw so the Dude text wins while the predicate holds.
     *
     * Return 'Stud', 'Draw', or null to leave the goods/printed type unchanged.
     *
     * WHY on Dude (not rewriting Shooter): printed Shooter stays Draw; hover / board
     * read the effective type from getDudeAttachmentBulletType, same as revolver goods.
     *
     * @return 'Stud'|'Draw'|null
     */
    public function getAbilityShooterOverride(Game $game): ?string
    {
        return null;
    }

    /**
     * When true, this Dude's contribution to a deed's control contest uses ModifiedBullets
     * instead of ModifiedInfluence (Rattler Young 'Un _24094). Does not make the deed Rowdy
     * — other dudes at a non-Rowdy deed still contest with influence.
     *
     * WHY on Dude (not a location Condition): the printed text only changes this Dude's
     * metric; stamping Rowdy would flip the whole deed to bullets.
     */
    public function contributesBulletsToDeedControl(): bool
    {
        return false;
    }

    /**
     * Extra casualties cleared after this Dude is aced to cover shootout lumps
     * (The Brute _24042: reduce remaining by 2). Base ace cover stays 2 (or 3 if
     * Harrowed); this is applied only on the Take Your Lumps ace path — not when
     * aced by a card ability.
     *
     * WHY on Dude (not EventDudeAced handleEvent): "suffer all you can" /
     * maxCasualtyCoverage / allowed modes need the bonus before the click is legal,
     * and remaining is updated after aceDudeFromPosseAsCasualty already ran events.
     */
    public function getCasualtyAceRemainingReduction(): int
    {
        return 0;
    }

    /**
     * Game-log hook when continuous ability Inf/Bullet bonuses change (edge only).
     * Override on cards that print those Whiles (Miranda _24082).
     */
    public function notifyAbilityStatBonusChanged(
        Game $game,
        int $oldInfluenceBonus,
        int $newInfluenceBonus,
        int $oldBulletBonus,
        int $newBulletBonus
    ): void {
    }

    /**
     * Drop temporary bullet modifiers and take them back out of ModifiedBullets.
     *
     * @return int bullet delta removed (0 when none were active)
     */
    public function clearTurnBullets(): int
    {
        $removed = $this->TurnBullets;
        $this->TurnBullets = 0;
        if ($removed !== 0) {
            $this->ModifiedBullets = max(0, $this->ModifiedBullets - $removed);
        }

        return $removed;
    }

    /**
     * Drop temporary influence modifiers and take them back out of ModifiedInfluence.
     *
     * @return int influence delta removed (0 when none were active)
     */
    public function clearTurnInfluence(): int
    {
        $removed = $this->TurnInfluence;
        $this->TurnInfluence = 0;
        if ($removed !== 0) {
            $this->ModifiedInfluence = max(0, $this->ModifiedInfluence - $removed);
        }

        return $removed;
    }

    /**
     * Drop temporary control points and take them back out of ModifiedControl.
     * Subtracts exactly what was granted so attached-goods control is preserved.
     *
     * @return int control points removed (0 when none were active)
     */
    public function clearTurnControl(): int
    {
        $removed = $this->TurnControl;
        $this->TurnControl = 0;
        $this->TurnControlLocation = '';
        if ($removed > 0) {
            $this->ModifiedControl = max(0, $this->ModifiedControl - $removed);
        }

        return $removed;
    }

    /**
     * Fold a location value bonus into ModifiedValue (Cattle Market _24122 +3).
     *
     * WHY AppliedLocationValueBonus: swap deed bonuses without double-add and without
     * wiping Rank+KF (or other durable bumps already in ModifiedValue).
     * $sourceId is the deed granting the bonus (0 when clearing).
     */
    public function applyLocationValueBonus(int $locationBonus, int $sourceId = 0): void
    {
        $baseline = $this->ModifiedValue - $this->AppliedLocationValueBonus;
        $this->ModifiedValue = $baseline + $locationBonus;
        $this->AppliedLocationValueBonus = $locationBonus;
        $this->AppliedLocationValueSourceId = $locationBonus !== 0 ? $sourceId : 0;
    }

    /**
     * Fold an attachment value bonus into ModifiedValue (e.g. La Quema _24145 +3).
     *
     * WHY AppliedAttachmentValueBonus: swap goods bonuses cleanly on attach/trade/discard
     * without double-add and without wiping Rank+KF or AppliedLocationValueBonus.
     */
    public function applyAttachmentValueBonus(int $attachmentBonus): void
    {
        $baseline = $this->ModifiedValue - $this->AppliedAttachmentValueBonus;
        $this->ModifiedValue = max(0, $baseline + $attachmentBonus);
        $this->AppliedAttachmentValueBonus = $attachmentBonus;
    }

    /**
     * Current in-play value (= ModifiedValue after optional location fold).
     *
     * WHY no Kung Fu math here: KF is folded into ModifiedValue in resetCard.
     * Prefer Game::refreshDudeLocationValue on moves so ModifiedValue stays durable
     * in the DB; this reader still folds when hover/grit pass $game before a refresh.
     *
     * WHY optional Game: no Game → strip location (unit / off-board reads).
     */
    public function getInPlayValue(?Game $game = null): int
    {
        // WHY refresh when available: persists + EventCardValueChanged / hover notify.
        // WHY is_callable: Card_Base_Test uses bare FakeGame (no LocationTrait).
        if ($game !== null && is_callable([$game, 'refreshDudeLocationValue'])) {
            $game->refreshDudeLocationValue($this);

            return $this->ModifiedValue;
        }

        $locationBonus = ($game !== null && is_callable([$game, 'getLocationValueBonusForDude']))
            ? $game->getLocationValueBonusForDude($this)
            : 0;
        $this->applyLocationValueBonus($locationBonus);

        return $this->ModifiedValue;
    }

    /**
     * Effective value of this dude when evaluated by a card effect controlled by
     * $effectControllerId. Adds conditional opposing-effect bonuses from attached Goods
     * (e.g. Tusk _24154 +5) only when $effectControllerId !== $this->ControllerId.
     */
    public function getValueForCardEffect(?Game $game, int $effectControllerId): int
    {
        $value = $this->getInPlayValue($game);
        if (
            $game !== null
            && $effectControllerId > 0
            && $effectControllerId !== $this->ControllerId
            && is_callable([$game, 'getCardsAttachedToDude'])
        ) {
            $opposingBonus = 0;
            foreach ($game->getCardsAttachedToDude($this->Id) as $attached) {
                if ($attached instanceof Goods) {
                    $opposingBonus += $attached->getHostValueBonusForOpposingEffects();
                }
            }
            $value = max(0, $value + $opposingBonus);
        }

        return $value;
    }

    /**
     * DT2e grit: ModifiedValue + bullets + influence (with min/max applied).
     * Value is clamped 1–13; bullets/influence floor at 0.
     * Pass $game to refresh location into ModifiedValue before reading.
     * Pass $effectControllerId when evaluating grit for a card effect so opposing-only
     * value bonuses (e.g. Tusk _24154 +5) are included before the 1–13 clamp.
     */
    public function getGrit(?Game $game = null, int $effectControllerId = 0): int
    {
        if ($effectControllerId > 0) {
            $value = $this->getValueForCardEffect($game, $effectControllerId);
        } else {
            if ($game !== null) {
                $this->getInPlayValue($game);
            }
            $value = $this->ModifiedValue;
        }

        if ($value < 1) {
            $value = 1;
        } elseif ($value > 13) {
            $value = 13;
        }

        return $value + max(0, $this->ModifiedBullets) + max(0, $this->ModifiedInfluence);
    }

    /**
     * DT2e setup: Gadget dudes are illegal in the starting gang unless the card
     * explicitly allows it (override on those cards). Other dudes are allowed
     * unless a card override forbids them (e.g. Harry).
     */
    public function canBeInStartingGang(): bool
    {
        return !$this->hasKeyword('Gadget');
    }

    public function getPropertyArray(Game $game): array
    {
        $properties = parent::getPropertyArray($game);
        $properties['bullets'] = $this->Bullets;
        $properties['modifiedBullets'] = $this->ModifiedBullets;
        $properties['turnBullets'] = $this->TurnBullets;
        $properties['influence'] = $this->Influence;
        $properties['modifiedInfluence'] = $this->ModifiedInfluence;
        $properties['turnInfluence'] = $this->TurnInfluence;
        $properties['control'] = $this->Control;
        $properties['modifiedControl'] = $this->ModifiedControl;
        $properties['bonusControl'] = $this->BonusControl;
        $properties['turnControl'] = $this->TurnControl;
        $properties['upkeep'] = $this->Upkeep;
        $properties['modifiedUpkeep'] = $this->ModifiedUpkeep;
        // WHY: Board seats and Dude hover show the current Stud/Draw, including
        // shootout overrides (Winchester Stud, Dave all-Draw). ModifiedShooter
        // stays the permanent attachment type.
        $properties['shooter'] = is_callable([$game, 'getDudeCurrentBulletType'])
            ? $game->getDudeCurrentBulletType($this)
            : (is_callable([$game, 'getDudeAttachmentBulletType'])
                ? $game->getDudeAttachmentBulletType($this)
                : $this->Shooter);
        $properties['bounty'] = $this->Bounty;
        // WHY pass $game: refresh ModifiedValue so hover shows Cattle Market (+3) at that seat.
        $properties['inPlayValue'] = $this->getInPlayValue($game);
        $properties['modifiedValue'] = $this->ModifiedValue;
        // WHY: Client paints influence-as-bullets + reminder token while at a deed (Rattler).
        $properties['contributesBulletsToDeedControl'] = $this->contributesBulletsToDeedControl();
        // WHY: Same as Outfit — hover / client need printed Action / React Used state.
        if ($this instanceof IHasActions) {
            $this->addActionProperties($game, $properties);
        }
        if ($this instanceof IHasReacts) {
            $this->addReactProperties($game, $properties);
        }

        return $properties;
    }
}

