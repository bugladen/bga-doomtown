# Job mark: crosshair icon on the marked Dude

## Ask
User: for a Job, when a mark is chosen, show an icon (crosshairs) on the marked Dude.

## What shipped
Deliberately a clone of the job-leader star plumbing (see 2026-12-10-02-job-leader-icon-log.md):
- PHP `JobTrait::announceJobMark(Dude)` -> silent notif `jobMarkChosen` (`mark_dude_id`, `card` props). Called from `Action_24216::resolveSelectMark` right after JOB_MARK_ID/LOCATION are set.
- `clearJobState` sends silent `jobMarkCleared` only if a mark was set (before the globals reset).
- `Game::getAllDatas()['jobMarkId']` for reconnect (also mirrored in FakeGame's own copy of getAllDatas — the harness has a *copy*, not the real method, so new gamedatas keys must be added to both).
- JS: `createDudeJobMarkBadgeHtml` / `setJobMarkIcon` in Utilities.js; wired into `createCardHtml`, `paintDudeStatBadges` (incl. its remove selector), shootout panel builder (Setup.js). `notif_jobMarkChosen/Cleared` + BOTH rows added to the `notifs` list in Notifications.js (lesson from the leader star bug: unlisted notif_* never fires live).
- CSS `.dt-card-job-mark` same top-right slot as `.dt-card-job-leader`. Art `img/tokens/job_mark.svg` (my own red crosshair with dark outline; placeholder-quality).

## WHYs
- Silent notif, no new log line: Mugging already logs "X marks Y for Mugging". Extra line would duplicate.
- Same slot as the leader star: mark is an opposing dude, leader is the caller's own, so never the same card.
- Hook is in the card Action, not a shared state: only Mugging sets a mark today. Future Jobs that set JOB_MARK_ID must call `announceJobMark` (noted in the PHPDoc).

## Watch
- JS/CSS/SVG unverified in a live Studio session; only PHP is tested (3 new cases in _24216_Test).
- If the mark is aced/leaves mid-job the node vanishes but jobMarkId stays until clearJobState (same as leader).
