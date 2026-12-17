# create-deed skill from `_24113`

## Ask
User: create a Create Deed skill using everything learned implementing 24113.

## What shipped
`.cursor/skills/create-deed/` — progressive-disclosure mirror of create-outfit/dude:

| File | Role |
|---|---|
| `SKILL.md` | Anatomy, Controller vs Owner, street vs Deed-{id} seats, shape table |
| `pattern-b.md` | Controller Noon Actin'; modal multi-step; Boot-on-mode; no duplicate boots log; availability traps |
| `pattern-a.md` | Thin stub — passives/Nightfall; point at outfit/dude Pattern A until a deed passive ships |
| `keywords.md` | Private/Public/OoT/Rowdy + trait tags |
| `wiring.md` | Actin' `getAllInPlayDeeds` scan WHY; hover; JS; CSS transform on location-anchor; test matrix |
| `references.md` | `_24113` canonical + Ike/stubs |
| `checklist.md` | Finish gate |

Sibling links updated: create-outfit, create-dude, create-action, create-spell, doomtown-bga (dropped "future create-deed").

## WHYs baked in (so next agent does not regress)
1. **Street ≠ play location** — Actin' must walk `getAllInPlayDeeds()`; never stuff streets into `getAllPlayLocations()`.
2. **No invent nearby** — `_24113` says wanted dude anywhere; rulebook nearby only when printed.
3. **Boot on mode resolve** — Back from step 2 must not leave deed booted.
4. **EventHub boots log only** — manual message + EventCardBooted duplicated (`2026-12-17-02`).
5. **Deed hover Actions** — base Deed `getPropertyArray` already fixed; skill says keep it.
6. **Cost↔Production OCR** — art-check warning from vision misread during `_24113`.

## Feel
Pattern A is intentionally thin — first real deed was Pattern B. Thickening Pattern A when the first "While nearby…" deed ability ships is the right time, not now (avoids inventing untested recipes).
