# create-dude skill (post-_24095)

## Why

User asked for a Create Dude skill from Mahogany lessons, using 7s create-character *layout* and existing create-outfit progressive disclosure — not 7s ability recipes.

## Shape chosen

Mirror create-outfit companions:

| File | Dude focus |
|---|---|
| SKILL.md | Anatomy, shape table, naming |
| pattern-a.md | Posse-join / forced — the shipped path |
| pattern-b.md | Thin — no Dude Actions yet; point at create-outfit |
| keywords.md | Loaded keywords + KF value (rulebook) |
| wiring.md | Event fire sites, mill, tests, job `context` note for agents |
| references.md / checklist.md | `_24095` canonical |

## WHYs preserved from Mahogany

- Shared `EventDudeJoinedPosse` over per-card branches in `actJoinPosse`
- Card-local mill (Corncob), not EventHub
- Job fire = same event + `context: 'job'` (agent note, not user prompt)
- KF via `getKeywordRating` / `getInPlayValue`, not skill

## Cross-links

Updated create-outfit sibling blurb + doomtown-bga card-type list / anti-pattern.

## Feeling

Pattern B is intentionally skinny so the next agent does not invent a fake Shootout-Action hub. Pattern A + keywords are where the real learning lived.
