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
    public int $Influence = 0;
    public int $ModifiedInfluence = 0;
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

    /** Ghost rock on this Dude from bounty (wanted while > 0). */
    public int $Bounty = 0;

    /**
     * Last influence / bullet ability bonuses folded into Modified* (Miranda _24082).
     * WHY persist: refresh must detect edges after clearTurnControl already dropped
     * ModifiedControl — comparing getAbility* before/after rebuild would miss the loss.
     */
    public int $AppliedAbilityInfluenceBonus = 0;
    public int $AppliedAbilityBulletBonus = 0;

    public function __construct()
    {
        parent::__construct();

        $this->Type = clienttranslate('Dude');
        $this->TypeCode = 'dude';
    }

    public function resetCard(): void
    {
        parent::resetCard();
        $this->ModifiedBullets = $this->Bullets;
        $this->ModifiedInfluence = $this->Influence;
        // WHY: Control is printed-only; permanent bonuses live on BonusControl.
        // Temporary TurnControl never survives a reset (leaving play / fresh card).
        $this->TurnControl = 0;
        $this->TurnControlLocation = '';
        $this->ModifiedControl = $this->Control + $this->BonusControl;
        $this->ModifiedUpkeep = $this->Upkeep;
        $this->Bounty = 0;
        $this->AppliedAbilityInfluenceBonus = 0;
        $this->AppliedAbilityBulletBonus = 0;
    }

    /**
     * Continuous card-text influence bonus (e.g. Miranda _24082 "While … has a control
     * point"). Folded into ModifiedInfluence by refreshDudeAttachmentBonuses after
     * control + goods so attachment rebuild cannot wipe the While.
     */
    public function getAbilityInfluenceBonus(): int
    {
        return 0;
    }

    /**
     * Continuous card-text bullet bonus (e.g. Miranda _24082 "While … has at least 2
     * bounty"). Folded into ModifiedBullets by refreshDudeAttachmentBonuses.
     */
    public function getAbilityBulletBonus(): int
    {
        return 0;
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
     * Poker face value while in play (DT2e): printed Rank + Kung Fu rating.
     * WHY: Kung Fu is not a skill — its rating adds to value for pulls / Techniques.
     */
    public function getInPlayValue(): int
    {
        $base = $this->Rank ?? 0;
        $kungFu = $this->getKeywordRating('Kung Fu');

        return $base + ($kungFu ?? 0);
    }

    /**
     * DT2e grit: current value + bullets + influence (with min/max applied).
     * Value is clamped 1–13; bullets/influence floor at 0.
     */
    public function getGrit(): int
    {
        $value = $this->getInPlayValue();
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
        $properties['influence'] = $this->Influence;
        $properties['modifiedInfluence'] = $this->ModifiedInfluence;
        $properties['control'] = $this->Control;
        $properties['modifiedControl'] = $this->ModifiedControl;
        $properties['bonusControl'] = $this->BonusControl;
        $properties['turnControl'] = $this->TurnControl;
        $properties['upkeep'] = $this->Upkeep;
        $properties['modifiedUpkeep'] = $this->ModifiedUpkeep;
        $properties['shooter'] = $this->Shooter;
        $properties['bounty'] = $this->Bounty;
        $properties['inPlayValue'] = $this->getInPlayValue();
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

