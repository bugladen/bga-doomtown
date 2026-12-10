# Create Action skill (from `_24216` group)

## Why now

User asked for a **Create Action** skill for this session and sessions in the 24216 group, capturing everything learned shipping Mugging + Jobs.

## Location

Project skill: `.cursor/skills/create-action/` (same tree as create-dude / create-outfit / create-spell).

## Layout

| File | Role |
|---|---|
| `SKILL.md` | Entry, naming collision table (Action card vs Action_NNNNN vs HandAction), shape table |
| `pattern-job.md` | Rulebook Job sequence; JobTrait vs card Action split; 4-window form UX; Job Shootout panel |
| `pattern-hand.md` | Actin' merge 4.7+4.8; atomic pay; World/Used trap; EventActionTriggered; discard at end |
| `wiring.md` | States/globals, add-a-Job steps, client UX checklist, tests |
| `references.md` | `_24216` exemplars + stub Jobs + journals |
| `checklist.md` | Finish + smoke |

## WHYs locked into the skill (do not regress)

1. **Actin' merge** — no separate Play Action hub.
2. **No pay GameState** — stash deduct inline.
3. **Discard at job end** — card stays in hand Used mid-job (`jobCard` Tippy).
4. **EventActionTriggered → Transition** — not Framework hardcode per Job.
5. **Leader form** — four real windows; skip empties; Join always visible; no (n/4).
6. **Job Shootout** panel title + hydrated `jobCard` + public home labels.

## Cross-links

Sibling blurb added on create-dude / create-outfit / create-spell.

## Feeling

This skill is heavier than create-dude Pattern B because Jobs are a framework feature that happened to land with the first Action card. Future hand Jobs should mostly be “new Action_NNNNN + mark/success states + JobTrait dispatch” — if someone reopens a pay seat or a second posse pipeline, the skill should stop them.
