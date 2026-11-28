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
    public int $Upkeep = 0;
    public int $ModifiedUpkeep = 0;

    /** "Stud" or "Draw". */
    public string $Shooter = '';

    /** Ghost rock on this Dude from bounty (wanted while > 0). */
    public int $Bounty = 0;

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
        $this->ModifiedControl = $this->Control + $this->BonusControl;
        $this->ModifiedUpkeep = $this->Upkeep;
        $this->Bounty = 0;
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
        $properties['upkeep'] = $this->Upkeep;
        $properties['modifiedUpkeep'] = $this->ModifiedUpkeep;
        $properties['shooter'] = $this->Shooter;
        $properties['bounty'] = $this->Bounty;
        $properties['inPlayValue'] = $this->getInPlayValue();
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

