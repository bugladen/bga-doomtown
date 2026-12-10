# Job posse: step 3 joiners never moved to the mark (24216)

User: "Dudes in the posse did not move to the mark's location" (Mugging).

## Root cause
Rulebook job step 3: dudes adjacent to the mark "boot to join the posse, and move to the mark's location" (at join time). `joinLeaderJobPosse` only booted + added to posse. The only move code was `moveJobLeaderPosseToMark`, which runs once when step 2 closes — so step 3 joiners (e.g. TS dudes joining a job against an opponent's home) were booted but stayed put, then fought/resolved "at the mark" from elsewhere. Steps 1–2 joiners were fine (bulk move at step 2 close).

## Fix
- Extracted `moveJobLeaderPosseDudeToMark(Dude, markLocation)` (also uses deed id as locationArg for deed marks, matching actMoveDude); bulk move uses it.
- `joinLeaderJobPosse` calls it when `JOB_FORM_STEP === 3`.
- WHY not move steps 1–2 joiners at join time: the rulebook moves the whole posse together after step 2, so a mid-window move would be wrong order (and step 2 joiners are adjacent to the *leader*, not the mark).

## Tests
Two new cases in `_24216_Test.php`: step 3 join boots + moves + notifies; step 2 close moves leader + early joiner to opponent home.

## The real UI bug (user screenshot: log said "moves to the mark's location" but dudes stayed)
Server was fine. Client `placeDudeOnOutfit` (Utilities.js) picked the outfit slot from `card.ownerId || card.controllerId`, NOT from `card.location`. Any dude moved to an *opponent's* `Home-N` got re-placed at their own outfit — visually no move. Also affected page refresh (`setupOutfitCards`) and call-out/Move into an opponent's home. Fix: parse `Home-(\d+)` from `card.location` first, owner/controller only as fallback. No JS test harness in repo, so no regression test for this one; the PHP step-3 fix above was a separate genuine bug.
