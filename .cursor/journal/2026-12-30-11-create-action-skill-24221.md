# create-action skill: fold in Sun in Yer Eyes `_24221`

User: update the Create Action skill with anything learned implementing 24221.

Last note was the card itself plus the later Both-button fix (`2026-12-30-10`). This is skill-only.

## What is actually new

Pinned Down already covers a single panel target. Copying 24236 without thought would have missed the modal and the Draw grant.

1. **Caster modal after the pick** stays in one GameState. Mode buttons (`-2` / become a draw / Both) confirm immediately. A second GameState is for an *opponent* choice (`_24257`), not for the caster's printed "or".
2. **"Target dude in this shootout"** is any posse dude, own or opposing — same as Pinned Down. Still filter `canOpposingShootoutAbilityAffectDude`. Booted stays legal (no boot).
3. **"Become a draw"** until shootout end uses `markDudeDrawUntilShootoutEnd` / `SHOOTOUT_DRAW_UNTIL_END`. Dave all-Draw is round-scoped and posse-wide; do not reuse it. Skip a hover Condition (panel already open). Board/hover follow `getDudeCurrentBulletType()`.
4. **Last-applied vs Stud-until-end.** Marking Draw drops the Stud list and clears `_24103` Condition — the board badge backup still paints Stud while that Condition is present. Marking Stud drops the Draw list. Dave all-Draw still wins for the round.
5. **Skip no-op modes.** Rulebook: if no part of the ability changes the game, it cannot be used. `-2` needs `ModifiedBullets > 0`. Become a draw needs effective type not already Draw. A dude with no legal mode is not a target.
6. **Optional "you may spend 1 GR"** is not `getTotalGhostRockCost`. Cost stays 0; availability stays true at 0 stash. Deduct the optional GR on confirm only when Both is chosen.
7. **Both requires both effects** (user, later the same day). If only one effect is legal, hide Both. Gate in `getLegalModesForDude` so a crafted `mode=both` is also rejected. JS already keys off `modesByDudeId`.
8. Ship `modesByDudeId` in state args so the client does not recompute legality.

## What I will not change

- PHP / tests. User asked skill only.
- Do not rewrite the Shootout section as if 24221 were the first hand Shootout Action. 24236 stays single-target canonical.
- `_24241` still a stub; skill should tell the next agent to reuse the Draw helper.

## Shipped

SKILL.md, pattern-hand.md, wiring.md, references.md, checklist.md. No PHP/tests.
