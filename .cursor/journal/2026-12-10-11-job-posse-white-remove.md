# jobFormLeaderPosse: white posse members + Remove from Posse

User: in jobFormLeaderPosse, Dudes in the posse should be white; add a button to remove a Dude from the posse.

## What
- PHP `actLeaveJobPosse(dude_id)` (JobTrait), registered in `jobFormLeaderPosse` possibleactions only. Rejects leader, non-members, non-controller, mark side. Notifies `jobPosseUpdated` (with log line) then `nextState('continue')`.
- `argJobFormLeaderPosse` now ships `removableDudeIds` (posse minus leader).
- JS (`Setup.js` showJobFormPosse): posse members (`args.leader_posse`) get `.dt-job-posse-member` (white outline, `doomtown.css`); non-leader members are clickable -> orange `dt-actin-selected` -> "Remove from Posse" button (`onLeaveJobPosse` in PlayerActions). Leader is white but inert.
- Tests: two cases in `_24216_Test.php`.

## UPDATE: removal now unboots (user request)
- New global `JOB_LEADER_JOIN_BOOTED` (also added to tests/harness/FakeGame.php constants — the harness has its own const list!). Only Dudes that booted *to join* are unbooted on leaving; step 4 joiners never boot and may have been booted by something else, so they stay booted. Cleared in clearJobState + beginJobAfterMarkEffects.
- Emits `cardUnbooted`. Step-3 move is still NOT reverted (already public; join Forceds already fired).
- Unbooted steps 1–3 Dudes become joinable again in the same window (intended).

## UPDATE 2: same treatment for jobFormMarkPosse (user request)
- `actLeaveJobPosse` now handles both sides via `JOB_FORMING_SIDE`; global renamed `JOB_JOIN_BOOTED` (ids are unique across sides, so one list serves both). Mark-side join now records join boots too.
- Mark args ship `removableDudeIds` = whole mark posse (the mark Dude only enters the posse at stJobCheckOpposition, so no protected member). Added `actLeaveJobPosse` + `continue => JOB_FORM_MARK_POSSE` to the state; mark join now `nextState('continue')` (same stale-args reason as leader).
- JS `showJobFormPosse` picks `mark_posse` vs `leader_posse` by `args.side`; button no longer leader-only.

## WHY decisions
- (superseded: originally boot wasn't refunded.) Step-3 move not reverted; rulebook has no voluntary posse-leave rule, so this is a UX affordance, not a rule.
- Added `nextState('continue')` to `joinLeaderJobPosse` too. Previously join never re-entered the state, so client args (joinable ids, posse) were stale after a join. Needed for the white highlight / removable list to update. `continue` -> same state already existed. Mark-side join still has no re-entry (no transition exists) — untouched.
- White uses `--dt-select-context` (same "locked-in context" meaning as Call Out). `:not(.dt-actin-selected)` so the orange pick wins on a selected member.
- Only the active player gets the highlight (showJobFormPosse early-returns for others). Could extend to spectators; didn't.

## Untested
JS/CSS have no harness — needs Studio eyeballing.
