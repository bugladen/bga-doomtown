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
 * Spell card type (hexes, miracles, spirits, etc. — distinguished by Keywords).
 * Concrete spells set printed values in their constructors.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards;

use Bga\Games\doomtown\Game;

abstract class Spell extends Card
{
    public function __construct()
    {
        parent::__construct();

        $this->Type = clienttranslate('Spell');
        $this->TypeCode = 'spell';
    }

    /**
     * DT2e 4.4 / Skills glossary: skill keyword a Dude needs to attach this spell.
     * Totems plant at locations (separate Noon play) — not learnable on a Dude.
     * Hex→Huckster, Miracle→Blessed, Spirit→Shaman.
     */
    public function getRequiredSpellcasterSkill(): ?string
    {
        if ($this->hasKeyword('Totem')) {
            return null;
        }
        if ($this->hasKeyword('Hex')) {
            return 'Huckster';
        }
        if ($this->hasKeyword('Miracle')) {
            return 'Blessed';
        }
        if ($this->hasKeyword('Spirit')) {
            return 'Shaman';
        }

        return null;
    }

    /**
     * Ghost Rock to learn/plant this spell at $location right now.
     *
     * WHY location: Mount Moriah (_24120) discounts spells played at its seat only.
     * Home / Town Square / other deeds keep the printed (or player-global) cost.
     */
    public function getEffectiveCostAtLocation(Game $game, int $playerId, string $location): int
    {
        $cost = parent::getEffectiveCost($game, $playerId);
        if (is_callable([$game, 'getSpellCostReductionAtLocation'])) {
            $cost -= (int) $game->getSpellCostReductionAtLocation($location);
        }

        return max(0, $cost);
    }

    /**
     * Cheapest current Learn-a-Spell cost for $playerId (hand overlay + affordability).
     *
     * WHY cheapest, not printed: a caster at Mount Moriah can make an otherwise
     * unaffordable spell legal. Overlay shows that best legal price; attach still
     * pays getEffectiveCostAtLocation for the chosen dude.
     */
    public function getEffectiveCost(Game $game, int $playerId): int
    {
        $printed = parent::getEffectiveCost($game, $playerId);
        if (
            $this->getRequiredSpellcasterSkill() === null
            || !is_callable([$game, 'getSpellAttachableDudesForPlayer'])
        ) {
            return $printed;
        }

        $cheapest = $printed;
        foreach ($game->getSpellAttachableDudesForPlayer($playerId, $this) as $dude) {
            $cheapest = min(
                $cheapest,
                $this->getEffectiveCostAtLocation($game, $playerId, (string) $dude->Location)
            );
        }

        return $cheapest;
    }

    public function getPropertyArray(Game $game): array
    {
        $properties = parent::getPropertyArray($game);
        // WHY: Attached Hex/Miracle/Spirit Actions / Reacts need Used state on hover / client.
        if ($this instanceof IHasActions) {
            $this->addActionProperties($game, $properties);
        }
        if ($this instanceof IHasReacts) {
            $this->addReactProperties($game, $properties);
        }

        return $properties;
    }
}
