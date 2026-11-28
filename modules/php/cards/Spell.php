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
