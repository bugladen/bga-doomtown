> Part of **create-spell**. Open from [SKILL.md](SKILL.md) whenever Keywords are non-empty.

## Spell school Keywords

Printed `Keywords[]` are `clienttranslate(...)` strings. Matching uses `Card::hasKeyword` / `getKeywordRating` (same helpers as Dudes).

| Keyword | Caster skill (`getRequiredSpellcasterSkill`) | Attach path |
|---|---|---|
| **Hex** | `Huckster` | Learn a Spell (4.4) onto Huckster (rating **0** still legal) |
| **Miracle** | `Blessed` | Learn a Spell onto Blessed |
| **Spirit** | `Shaman` | Learn a Spell onto Shaman |
| **Totem** | `null` (check Totem **before** Spirit — Totems also print Spirit) | **Plant** at a location (separate Noon play) — never Learn a Spell |

Do not invent a second school parser. Extend `Spell::getRequiredSpellcasterSkill()` only when a new school keyword appears in rules.

## Skills vs Kung Fu

Caster skills (Huckster / Blessed / Shaman / Mad Scientist) are typed keywords with ratings on **Dudes**. Kung Fu is **not** a skill (rulebook) — it adds to dude value via `ModifiedValue` (`Dude::resetCard`) and thus to **grit**.

Skill tests use `Dude::getKeywordRating('Huckster')` (etc.). Missing skill → `null` → Action unavailable (do not cast with rating 0 unless the dude actually has `Huckster 0`).

## Loaded glossary (spell-adjacent)

| Term | Rule (summary) | Code note |
|---|---|---|
| **Hex / Miracle / Spirit** | Spell type; bold text may include `Hex N` as difficulty | Difficulty is the number (or X); school is the Keyword |
| **Totem** | Spirit that attaches to a **location**; any Shaman there may use it | Exclude from Learn a Spell |
| **Grit** | Value + bullets + influence (mins/maxes) | `Dude::getGrit()` |
| **Pull** | Reveal top of deck; then discard (jokers: choose value, then **ace**) | `pullTopCardFromPlayerDeck` + `finishPull` |

## Do not

- Treat Totem as learnable because it also has Spirit.
- Hardcode `"Hex"` string compares for attach — use `getRequiredSpellcasterSkill()`.
- Assume Neutral Gang means no controller — ControllerId follows the host Dude after attach.
