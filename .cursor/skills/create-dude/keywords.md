> Part of **create-dude**. Open from [SKILL.md](SKILL.md) whenever Keywords are non-empty — rulebook Loaded Keywords + skills first.

## Keywords on Dudes

Printed `Keywords[]` are `clienttranslate(...)` strings. Matching helpers:

| Helper | Behavior |
|---|---|
| `Card::hasKeyword('Kung Fu')` | Exact **or** prefix `"Kung Fu "` (so `Kung Fu 1` matches). Printed and granted labels both count. |
| `Card::getKeywordRating('Kung Fu')` | `1` from `Kung Fu 1`; bare keyword → `0`; missing → `null`. Printed + granted: higher rating wins. |

Do not invent a second keyword parser per card.

**Granting a keyword in play:** `grantKeywordToDude` / `removeGrantedKeywordFromDude` only. Grants live on `GrantedKeywords` (cleared by `resetCard`). A rating change queues `EventDudeKeywordChanged`. Do not append to printed `Keywords` — leave-play would keep the grant, and cards that read the board (Bobo `_24045`) would never see the change.

### Loaded keywords (rulebook glossary — implement rules, not just display)

| Keyword | Rule (summary) | Code note |
|---|---|---|
| **Kung Fu N** | Rating adds to dude **value** while in play; enables Techniques (not a skill). | Folded into `ModifiedValue` in `Dude::resetCard` (`Rank + KF`). `getInPlayValue` / grit read `ModifiedValue` (location bonuses fold via `AppliedLocationValueBonus`). Props: `modifiedValue` / `inPlayValue`. |
| **Gadget** | Invented by a Mad Scientist; illegal in starting gang unless card allows. | `Dude::canBeInStartingGang()` already returns false when `hasKeyword('Gadget')`. Recruit/buy paths must invent, not normal Noon recruit. |
| **Harrowed** | Special casualty options (home booted covers 1, etc.). | Casualties in `ShootoutTrait` — extend there when coding Harrowed text; keyword alone is display + future gates. |
| **Abomination** | Trait many cards target; not always "loaded" with default rules. | Prefer `hasKeyword('Abomination')` for targeting. Rattler `_24094` / The Brute `_24042` ship it for targeting only — Brute's casualty Text is a separate Pattern A **Dude hook** (`getCasualtyAceRemainingReduction` in Take Your Lumps math), not an Abomination rule and not `EventDudeAced`. |
| **Deputy** | Trait keyword with no built-in rulebook rules text; targeted or granted by other cards (e.g. `_24231`, `_24168`). | Keep in `Keywords[]` (`clienttranslate('Deputy')`) and match via `hasKeyword('Deputy')`. Exemplars: Nabbe `_24071`, Hattie `_24076`. Hattie's Shootout text keys off **wanted**, not Deputy. |
| **Non-Unique** | Overrides Dude default Unique. | `Card::isUnique()`. |
| **Unique** | Default for Dudes — one owned in play. | Already default via `isUnique()`. |
| **Transient** | Check rulebook / card text when implementing; do not invent. | — |

### Loaded keywords on Deeds (Dude abilities often apply them)

| Keyword | Rule (summary) | Code note |
|---|---|---|
| **Rowdy** | Control of a Rowdy deed is determined by total **bullets** rather than influence. | `LocationTrait::isDeedRowdy` = `hasKeyword('Rowdy') \|\| hasCondition(Game::ROWDY_CONDITION)`. Contest via `getControlContestTotalsAtDeed` → `resolveDeedControllerId`. Board icon `.dt-card-rowdy` / `img/tokens/rowdy.png`. Temporary grants (Ike `_24079`) stamp Condition `'Rowdy'` and clear after next Production (EventHub) — do not strip printed Keywords. Per-dude "I use bullets for control" (Rattler `_24094`) is **not** Rowdy — use `contributesBulletsToDeedControl()` so only that Dude's contribution flips. |

**Rowdy is not a shootout effect.** Control rechecks already run when dudes move to/from a deed (`refreshDeedControlAfterMove`, including posse join into a deed seat). No separate "shootout at Rowdy deed" combat rule.

### Skills (typed keywords with ratings)

Mad Scientist / Huckster / Blessed / Shaman (e.g. `Huckster 2`) are **skills**. Kung Fu is **not** a skill (rulebook). Skill checks / invent / cast are separate systems — when implementing, use `getKeywordRating('Huckster')` etc.; do not treat KF as a skill target.

**Dude with only `Huckster N` / `Blessed N` (no cast Text on the Dude):** constructor Keywords are enough for attach gates + skill tests on **Spell** cards. **Blessed 0 still counts** — `dudeCanAttachSpell` is `getKeywordRating('Blessed') !== null`, not `> 0`. Casting is implemented on the Hex/Miracle/Spirit ([`create-spell`](../create-spell/SKILL.md)). If the Dude *also* has React/Noon text about Hexes (Dave `_24086`) or While text about Mystical goods / Melee Weapons (Erik `_24070`), that clause is Pattern A / B on the Dude — still do not put cast logic on the Dude.

**"Melee Weapon" on Dude text:** require `hasKeyword('Melee')` **and** `hasKeyword('Weapon')`. A Weapon without Melee (Shotgun) does not qualify.

### Attachment limit keywords (usually on Goods, gate on Dude)

Attire / Horse / Weapon — one each per dude. Enforce on attach paths (`LocationTrait` / buy goods), not on every Dude constructor.

### Experienced

Experienced N versions replace in play under rulebook Experienced rules — do not trigger enters-play / leaves-play / discard effects on replace. Implementation TBD; do not invent from Reloaded summaries.

### Do not

- Assume Keywords are flavor-only — check Loaded Keywords + the card's Text.
- Add KF to poker-hand Rank evaluation — value for **pulls / Techniques** is `getInPlayValue()`, separate from draw-hand faces.
- Hardcode `"Kung Fu 1"` string compares — use `hasKeyword` / `getKeywordRating`.
