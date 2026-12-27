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
 * Deed card type — control and production.
 * Concrete deeds set printed values in their constructors.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\Dude;

abstract class Deed extends Card
{
    public int $Control = 0;
    public int $ModifiedControl = 0;
    public int $Production = 0;
    public int $ModifiedProduction = 0;

    /**
     * Last continuous ability CP bonus folded into ModifiedControl (Cattle Market _24122).
     * WHY persist: refresh must detect gain/loss edges after another Ranch enters/leaves —
     * comparing only ModifiedControl would miss no-ops and double-notify.
     */
    public int $AppliedAbilityControlBonus = 0;

    /**
     * Last continuous ability Production bonus folded into ModifiedProduction
     * (e.g. Long Strides Ranch _24117).
     */
    public int $AppliedAbilityProductionBonus = 0;

    /**
     * How many The Orphanage (_24111) −1 CP / +2 production stamps are active.
     * WHY persist stacks (not only the hover Condition): Conditions are a unique
     * set, so a second Orphanage cannot stamp twice. A 3-CP deed still has 2+
     * after the first −1 and must take another −1 / +2 until Production end.
     */
    public int $OrphanageStacks = 0;

    public function __construct()
    {
        parent::__construct();

        $this->Type = clienttranslate('Deed');
        $this->TypeCode = 'deed';
    }

    public function resetCard(): void
    {
        parent::resetCard();
        $this->ModifiedControl = $this->Control;
        $this->ModifiedProduction = $this->Production;
        $this->AppliedAbilityControlBonus = 0;
        $this->AppliedAbilityProductionBonus = 0;
        $this->OrphanageStacks = 0;
        $this->removeCondition(Game::ORPHANAGE_CONDITION);
    }

    /**
     * Timed −1 control per Orphanage stack (until after next Production).
     * Folded by refreshDeedAbilityControl separately from ability CP so Cattle
     * Market does not log a Ranch edge when Orphanage applies.
     */
    public function getTimedControlModifier(): int
    {
        return -1 * (int) $this->OrphanageStacks;
    }

    /**
     * Timed +2 production per Orphanage stack (until after next Production).
     * Folded by refreshDeedAbilityProduction separately from ability production
     * so Long Strides Ranch does not log a Horse edge when Orphanage applies.
     */
    public function getTimedProductionModifier(): int
    {
        return 2 * (int) $this->OrphanageStacks;
    }

    /**
     * Whether this deed is currently in play on a street or Out of Town.
     */
    public function isInPlay(): bool
    {
        return str_starts_with($this->Location, 'StreetLeft-')
            || str_starts_with($this->Location, 'StreetRight-')
            || str_starts_with($this->Location, 'OutOfTown-');
    }

    /**
     * Cost increase this in-play deed applies to another player's deeds (Sherman Mortgage _24124).
     */
    public function getOtherPlayerDeedCostIncrease(Game $game, int $playerId): int
    {
        return 0;
    }

    /**
     * Ghost Rock discount this in-play deed grants to spells played at its seat
     * (Mount Moriah Cemetery _24120). Folded by Spell::getEffectiveCostAtLocation.
     *
     * WHY on Deed: "this location" is the deed's dude seat (`Deed-{id}`), not the
     * street pile. Homes and Town Square have no deed hook.
     */
    public function getSpellCostReductionAtThisLocation(Game $game): int
    {
        unset($game);

        return 0;
    }

    /**
     * Breakdown of in-play deeds increasing this deed's cost for $playerId.
     *
     * @return list<array{source: Deed, amount: int}>
     */
    public function getCostIncreaseSources(Game $game, int $playerId): array
    {
        $sources = [];
        foreach ($game->getAllInPlayDeeds() as $deed) {
            $amount = $deed->getOtherPlayerDeedCostIncrease($game, $playerId);
            if ($amount > 0) {
                $sources[] = ['source' => $deed, 'amount' => $amount];
            }
        }

        return $sources;
    }

    /**
     * Ghost Rock $playerId pays to build/invent this deed from hand right now.
     */
    public function getEffectiveCost(Game $game, int $playerId): int
    {
        $cost = parent::getEffectiveCost($game, $playerId);
        foreach ($game->getAllInPlayDeeds() as $deed) {
            $cost += $deed->getOtherPlayerDeedCostIncrease($game, $playerId);
        }

        return max(0, $cost);
    }

    /**
     * Continuous card-text control bonus (e.g. Cattle Market _24122 "If another Ranch…").
     * Folded into ModifiedControl by refreshDeedAbilityControl.
     */
    public function getAbilityControlBonus(Game $game): int
    {
        return 0;
    }

    /**
     * Continuous card-text production bonus (e.g. Long Strides Ranch _24117).
     * Folded into ModifiedProduction by refreshDeedAbilityProduction.
     */
    public function getAbilityProductionBonus(Game $game): int
    {
        return 0;
    }

    /**
     * Value bonus granted to every Dude standing at this deed's seat (Cattle Market +3).
     * Folded into Dude::ModifiedValue via refreshDudeLocationValue / AppliedLocationValueBonus.
     */
    public function getValueBonusForDudesHere(): int
    {
        return 0;
    }

    /**
     * Continuous influence modifier this in-play deed applies to $dude (Hustings _24110).
     * Folded into Dude::ModifiedInfluence via refreshDudeAttachmentBonuses.
     *
     * WHY on Deed (not Dude::getAbilityInfluenceBonus): the source is another card on
     * the street. Folding it into the Dude While bonus would make Miranda's edge log
     * fire when Hustings applies or lifts.
     */
    public function getInfluenceBonusForDude(Game $game, Dude $dude): int
    {
        unset($game, $dude);

        return 0;
    }

    /**
     * Game-log / client hook when continuous ability CP on this deed changes (edge only).
     * Override on cards that print those Whiles (Cattle Market _24122).
     */
    public function notifyAbilityControlBonusChanged(
        Game $game,
        int $oldBonus,
        int $newBonus
    ): void {
    }

    /**
     * Game-log / client hook when continuous ability Production on this deed changes (edge only).
     * Override on cards that print those Whiles (Long Strides Ranch _24117).
     */
    public function notifyAbilityProductionBonusChanged(
        Game $game,
        int $oldBonus,
        int $newBonus
    ): void {
    }

    public function getPropertyArray(Game $game): array
    {
        $properties = parent::getPropertyArray($game);
        $properties['control'] = $this->Control;
        $properties['modifiedControl'] = $this->ModifiedControl;
        $properties['production'] = $this->Production;
        $properties['modifiedProduction'] = $this->ModifiedProduction;
        // WHY: Same as Dude / Outfit — hover / client need printed Action Used state.
        if ($this instanceof IHasActions) {
            $this->addActionProperties($game, $properties);
        }
        // WHY: Same as Dude / Outfit — hover needs printed React Used state.
        if ($this instanceof IHasReacts) {
            $this->addReactProperties($game, $properties);
        }

        return $properties;
    }
}
