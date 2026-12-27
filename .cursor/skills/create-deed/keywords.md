> Part of **create-deed**. Open from [SKILL.md](SKILL.md) whenever Keywords are non-empty — rulebook Loaded Keywords first.

## Keywords on Deeds

Printed `Keywords[]` are `clienttranslate(...)` strings. Matching helpers:

| Helper | Behavior |
|---|---|
| `Card::hasKeyword('Private')` | Exact **or** prefix `"Private "` |
| `Card::getKeywordRating(...)` | Rare on deeds; same as Dude |

Do not invent a second keyword parser per card.

### Location privacy (rulebook glossary)

| Keyword | Rule (summary) | Code note |
|---|---|---|
| **Private** | Dudes joining a posse at a Private location **owned by another player** gain 1 bounty each. Homes are always Private. | `ShootoutTrait::isPrivateLocation` → `hasKeyword('Private')` for deeds. `applyPrivateShootoutBounty` on join / shootout begin. **Constructor Keywords only** — no per-deed Private Action code. |
| **Public** | No bounty for joining a posse at a Public location owned by another player. | Same path: not Private ⇒ not Private bounty. Prefer printing `Public` for clarity / future filters. |
| **Out of Town** | Not placed on your street; **not adjacent to any location** (including other OoT deeds). | Build path places on Out of Town pile. Nearby filters must treat OoT as isolated. |

### Control / trait keywords

| Keyword | Rule (summary) | Code note |
|---|---|---|
| **Rowdy** | Control contested by total **bullets** rather than influence. | `LocationTrait::isDeedRowdy` = `hasKeyword('Rowdy') \|\| hasCondition(Game::ROWDY_CONDITION)`. Contest via `getControlContestTotalsAtDeed`. Temporary grants (Ike `_24079`) stamp Condition `'Rowdy'` and clear after next Production via EventHub — do **not** strip printed Keywords. Per-dude "I use bullets for control" (Rattler) is **not** Rowdy. |
| **Saloon** / **Casino** / **Ranch** / **Government** / **Holy Ground** / **Strike** | Trait tags other cards target. | Prefer `hasKeyword('Saloon')` etc. When Text says **"another Ranch"** (Cattle Market `_24122`), use `countOtherInPlayDeedsWithKeyword($self, 'Ranch')` — excludes this instance; two Ranches (including two Cattle Markets) each count. Keyword alone is usually display + targeting until a card Text cares. Killer Bunnies `_24119` extra Nightfall discard is printed Text on that deed, not a Casino loaded-keyword rule. Mount Moriah `_24120` spell-cost −1 is printed Text, not a Holy Ground loaded-keyword rule. Nickel Night Inn `_24121` nearby low-value boot is printed Text, not a Saloon loaded-keyword rule. Railroad Station `_24141` via-effect move is printed Text, not a Private loaded-keyword rule. The Orphanage `_24111` all-deeds CP / production shift is printed Text, not a Government loaded-keyword rule. |
| **Non-Unique** | Each player may put any number into play. | `Card::isUnique()` / Non-Unique override. |

### Do not

- Re-implement Private bounty on the deed class — framework already does it from Keywords.
- Assume every deed is Private — check the JPG / Keywords (many are Public).
- Treat Rowdy as a shootout combat rule — it only changes the **control contest metric**.
- Invent adjacency for Out of Town when implementing "nearby".
