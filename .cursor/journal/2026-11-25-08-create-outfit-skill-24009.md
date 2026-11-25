# create-outfit skill update (post-_24009 / Conditions)

## Why

User asked to fold lessons from Law Dogs `_24009` and recent Sloane Condition work into the create-outfit skill so the next outfit agent does not re-discover mid-flow Back, multi-select wipe, or Wanted visuals.

## What changed in the skill

- **SKILL.md** — shape table: bounty/Wanted, multi-step Actin', ModifiedInfluence thresholds, Conditions; naming note for step-2 GameStates; description mentions multi-step + visuals.
- **pattern-b.md** — multi-step state ids (`4`/`5`+code), mid-flow Back vs `Game::actBack`, server-side eligibility, bounty notify contract, JS button-wipe + disabled-Confirm traps.
- **pattern-a.md** — Conditions section (pending marker vs permanent label; clear Condition before wiping pending id).
- **wiring.md** — step-2 id convention, Law Dogs multi-select UX, enter-vs-buttons ownership, Wanted strip reuse table, expanded regression bullets.
- **checklist.md** — multi-step / Confirm disabled / mid-flow Back / bounty / Conditions / server filters; smoke for Wanted + multi-step Back.
- **references.md** — which-exemplar matrix; `_24009` / Condition / Wanted CSS + token paths; both test suites.

## Feeling

Skill was Sloane-shaped; `_24009` was the second real Outfit and exposed the multi-step / client pitfalls the first card never hit. Encoding WHYs (especially "do not Game::actBack on step 2" and "do not re-show from button updates") matters more than file lists — those are the ones future agents will "simplify" away.
