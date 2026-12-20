> Part of **create-good**. Open from [SKILL.md](SKILL.md) when checking Goods keywords, attach restrictions, trading, or inventing.

## Goods Keywords & Framework Behavior

All keywords live in `$this->Keywords` wrapped in `clienttranslate(...)` and are queried via `$card->hasKeyword('...')` / `$card->getKeywordRating('...')`.

| Keyword | Framework support (already shipped) | Notes when implementing a Good |
|---|---|---|
| `Weapon` | Per-dude attach limit (max 1 Weapon per Dude in 4.2 Buy Goods & 4.3 Trade Goods) | Not a deck cap — deck cap is only the standard 4-of-same-suit-and-value rule |
| `Horse` | Per-dude attach limit (max 1 Horse per Dude); Long Strides Ranch (`_24117`) counts controlled Horses for +2 production and attaches Horses from hand | Keep `Horse` exact so `hasKeyword('Horse')` matches |
| `Attire` | Per-dude attach limit (max 1 Attire per Dude) | Usually grants Influence / Control / defensive effects |
| `Sidekick` | `ShootoutTrait` allows discarding a Sidekick in the active posse to cover 1 casualty (`discardSidekickAsCasualty`) | No 1-per-dude limit unless printed; still refreshes host stats on discard |
| `Gadget N` | Blocked from 4.2 Buy Goods; invented via `actInventGadget` (`Mad Scientist` skill test vs difficulty `N`, DT2e p. 29) or card effects (`_24117`). Once in play, behaves like normal Goods (tradable to any Dude) | Write `clienttranslate('Gadget 6')` — `hasKeyword('Gadget')` matches prefix and `getKeywordRating('Gadget')` returns `6` |
| `Mystical` | Keyword match for cards that reference Mystical goods | Constructor keyword only unless card adds a trait |
| `Melee` | Sub-keyword alongside `Weapon` (e.g. "Melee Weapon") | Constructor keyword only |
| `Improvement` | Blocked from Dude attach/trade (`FrameworkActionsTrait` / `LocationTrait` reject attaching Improvements to Dudes — they attach to deeds) | Verify deed-attach support before implementing an Improvement |
| `Unique` | Enforced across play (cannot bring a second copy of a Unique title into play) | Goods are non-Unique by default — multiple copies of Faithful Hound, Shotgun, etc. can be in play at once |

## Rulebook reminders (DT2e)

- **No 1-per-deck Goods limit**: only the 4-of-same-suit-and-value deck-building rule and `Unique` (when printed) apply.
- **Per-dude limits (`Weapon`, `Horse`, `Attire`)**: checked per Dude, not per player or per deck.
- **Trading (`4.3 Trade Goods`)**: receiver must be unbooted at a controlled location; giver may be booted; Goods may be booted. Goods with printed "cannot be traded" override `canBeTraded(): bool`.
- **Gadgets once in play**: any Dude can hold/trade an already-invented Gadget without Mad Scientist skill.
