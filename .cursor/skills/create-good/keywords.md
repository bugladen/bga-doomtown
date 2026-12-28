> Part of **create-good**. Open from [SKILL.md](SKILL.md) when checking Goods keywords, attach restrictions, trading, or inventing.

## Goods Keywords & Framework Behavior

All keywords live in `$this->Keywords` wrapped in `clienttranslate(...)` and are queried via `$card->hasKeyword('...')` / `$card->getKeywordRating('...')`.

| Keyword | Framework support (already shipped) | Notes when implementing a Good |
|---|---|---|
| `Weapon` | DT2e: max 1 Weapon per Dude. **4.2 Buy Goods / 4.3 Trade Goods do not currently enforce this.** Card-effect attach (`_24149`) must call `dudeHasAttachedKeyword($dudeId, 'Weapon')` | Not a deck cap — deck cap is only the standard 4-of-same-suit-and-value rule. "Non-Melee Weapon" means `Weapon` without `Melee` |
| `Horse` | DT2e: max 1 Horse per Dude. Long Strides Ranch (`_24117`) counts controlled Horses for +2 production and attaches Horses from hand. Same 4.2 enforcement gap as Weapon | Keep `Horse` exact so `hasKeyword('Horse')` matches |
| `Attire` | DT2e: max 1 Attire per Dude. Same 4.2 enforcement gap as Weapon | Usually grants Influence / Control / defensive effects. Fancy New Hat `_24179` is Attire +1 influence plus an `eventCheck` immunity — see [pattern-a.md](pattern-a.md) |
| `Sidekick` | `ShootoutTrait` allows discarding a Sidekick in the active posse to cover 1 casualty (`discardSidekickAsCasualty`) | No 1-per-dude limit unless printed; still refreshes host stats on discard |
| `Gadget N` | Blocked from 4.2 Buy Goods; invented via `actInventGadget` (`Mad Scientist` skill test vs difficulty `N`, DT2e p. 29) or card effects (`_24117`). Once in play, behaves like normal Goods (tradable to any Dude) | Write `clienttranslate('Gadget 6')` — `hasKeyword('Gadget')` matches prefix and `getKeywordRating('Gadget')` returns `6` |
| `Mystical` | Keyword match for cards that reference Mystical goods | Constructor keyword only unless card adds a trait |
| `Melee` | Sub-keyword alongside `Weapon` (e.g. "Melee Weapon") | Constructor keyword only. Cards that say "non-Melee Weapon" ignore Melee Weapons (`_24149`, `_24174`) |
| `Improvement` | Blocked from Dude attach/trade (`FrameworkActionsTrait` / `LocationTrait` reject attaching Improvements to Dudes — they attach to deeds) | Verify deed-attach support before implementing an Improvement |
| `Unique` | Enforced across play (cannot bring a second copy of a Unique title into play) | Goods are non-Unique by default — multiple copies of Faithful Hound, Shotgun, Winchester, etc. can be in play at once (`CHOSEN_ACTION`) |

## Rulebook reminders (DT2e)

- **No 1-per-deck Goods limit**: only the 4-of-same-suit-and-value deck-building rule and `Unique` (when printed) apply.
- **Per-dude limits (`Weapon`, `Horse`, `Attire`)**: checked per Dude, not per player or per deck. Until 4.2 enforces them, any new attach path must check `dudeHasAttachedKeyword()`.
- **Trading (`4.3 Trade Goods`)**: receiver must be unbooted at a controlled location; giver may be booted; Goods may be booted. Goods with printed "cannot be traded" override `canBeTraded(): bool`.
- **Gadgets once in play**: any Dude can hold/trade an already-invented Gadget without Mad Scientist skill.
