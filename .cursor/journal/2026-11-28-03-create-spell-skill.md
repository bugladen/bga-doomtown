# create-spell skill (post-_24181)

## Why

User asked for a Create Spell skill from Soul Blast / Learn-a-Spell lessons, using 7s progressive-disclosure *layout* and existing create-dude / create-outfit companions — not 7s Sorcerer recipes.

## Shape chosen

Mirror create-dude companions, with spell-specific splits:

| File | Focus |
|---|---|
| SKILL.md | Anatomy, shape table, attach lifecycle pointer |
| keywords.md | Hex/Miracle/Spirit/Totem → caster schools |
| casting.md | Skill test order, grit, pull/finishPull, jokers, margin |
| pattern-b.md | Shootout Hex Action + panel JS + state ids |
| pattern-a.md | Thin — After-cast React needs shared event (Dave) |
| wiring.md | Hub, attachment scanner, FakeGame trap, tests |
| references.md / checklist.md | `_24181` canonical |

## WHYs preserved from Soul Blast

- Shootout hub mirrored Resolution (not one-off buttons)
- Attachments under `Dude-{id}` must be scanned
- Skill test is a cost: Boot spell → pull → effects; Used on fail
- Empty posse → end without flee
- Joker value GameState; ace joker after use
- Action Name === Title avoids `Soul Blast: Soul Blast`
- Opposing targets: shootout **panel** highlights, not board actin
- FakeGame must mirror Game constants

## Cross-links

Updated create-dude / create-outfit sibling blurbs, create-dude pattern-b + wiring Shootout rows, doomtown-bga card-skill list.

## Feeling

casting.md is the load-bearing file — next Noon Hex should read it before inventing a second pull API. Pattern A stays skinny until Dave forces `EventSpellCast`.
