# create-action skill: fold in Bounty Hunter `_24238`

User: update the Create Action skill with anything learned implementing 24238.

Last note was the card itself (`2026-12-29-01`). This is skill-only.

## What belongs in the skill

Bounty Hunter is the first **hand Noon Action that issues a callout**. Belligerence / Hiding in the Shadows stay the non-Job Noon exemplars for target-select. 24238 is a different shape: after the wanted-dude pick, the effect leaves High Noon and enters the callout/shootout machine.

- Non-Job, `RequiresLeaderSelected = false`. The Gunslinger is the callout leader and does not exist until after pay. Do **not** send this through chooseLeader.
- Reuse `CALL_OUT_*` + `announceCallOutIssued` + `stShootoutBegin` (Bass `_24077` / create-dude pattern-b). Do not invent a parallel shootout seeder.
- Printed **"cannot refuse"** skips `HIGH_NOON_CALL_OUT_RESPOND` even when the mark is unbooted or at home. Default card-effect callouts can still be refused (rulebook 4.9) — only skip respond when the card says cannot refuse, or the mark is booted.
- Card-effect callouts may ignore Noon home / same-location restrictions. 24238 satisfies same-location by spawning the token **at** the mark.
- Callout marks are opposing (`ControllerId !== acting player`). create-dude pattern-b already says this. Extra 24238 reason: `stShootoutBegin` needs two controllers.
- Gunslinger Noon spawn: `spawnGunslingerTokenAtLocation`. Do not reuse `spawnGunslingerTokenInPosse` (needs shootout side) or `spawnGunslingerTokenInJobLeaderPosse` (needs forming job). Token stays out of a posse until shootout begin. Removal stays on `_24261` `EventShootoutEnded`.
- Post-pay zombie: do **not** call `HandAction::isAvailableToPlayer` after discard. Pick first remaining eligible target. 24223 / 24226 / 24238 already do this; I had a stale memory that 24226 still gated on availability — disk says it does not.
- Used after announce: `setUsed` then discard clears Used. Assert `actionUsed` true then false, not `Used === true` on the discarded card.
- JS: reuse `showHighNoon24223` for post-pay single-dude select.

## What I will not change

- PHP / tests. User asked skill only.
- create-dude / create-spell. `_24203` is a Noon Spirit callout and can reuse the spawn helper later; that belongs in those skills when those cards are implemented.
- `_24218` is a future hand Noon callout where *one of your dudes* is the leader — different from 24238's spawned token. Skill should mention the distinction so the next agent does not copy `RequiresLeaderSelected = false` onto 24218 blindly.

## Stale wiring tip to fix while here

wiring.md still says "assert card still in hand mid-job". Discard is on announce (2026-12-10). 24238 tests discard immediately. Leaving that tip would make the next Action test wrong.

## Shipped

SKILL.md, pattern-hand.md, wiring.md, references.md, checklist.md. No PHP/tests.

I first treated opposing-only as an open rules question. create-dude pattern-b already locks "call out" to an opponent, so the Action skill follows that rather than reopening it.

24226 zombie on disk already skips `isAvailableToPlayer`. The skill states the post-pay rule without claiming 24226 is currently broken.
