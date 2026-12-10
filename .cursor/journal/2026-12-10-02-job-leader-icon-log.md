# Job leader: icon + game log

## Ask
User: when a leader is chosen for a Job, the card needs an icon showing it is the leader, and the leader must be mentioned in the game log. (Preceded by a rulebook Q: in a normal shootout/call-out the leader is just the caller, not "chosen".)

## What shipped
- PHP `JobTrait::announceJobLeader(Dude, playerId, ?Card $jobCard)` -> notif `jobLeaderChosen`, log `${player_name} chooses ${card_inject_code} to lead ${job_inject_code}` (plain "lead the job" when no job card). Hydrates `card` props.
- Called from `payAndTriggerInHandAction` right after the "plays <card>" notif, only if `$action->isJob()`. Log order reads: plays Mugging -> chooses X to lead Mugging.
- `clearJobState` sends silent `jobLeaderCleared` (only if a leader was set).
- `getAllDatas()['jobLeaderId']` for reconnect.
- JS: `createDudeJobLeaderBadgeHtml` reads `gamedatas.jobLeaderId`; wired into `createCardHtml`, `paintDudeStatBadges`, shootout panel builder. `setJobLeaderIcon(id)` moves/clears icon on board + panel. `notif_jobLeaderChosen` / `notif_jobLeaderCleared`.
- CSS `.dt-card-job-leader` top-right (rowdy slot; rowdy is deeds-only so no clash). Art `img/tokens/job_leader.svg` (my own sheriff star, placeholder-quality — swap if the user has real art).

## WHYs
- Single source `gamedatas.jobLeaderId` instead of a per-card flag: cards get re-rendered constantly (splay, moves, panel copies); any builder that asks the one source stays correct and reconnect is free.
- Announce at the pick (before JOB_ACTIVE) because the leader is chosen at Actin' time; `beginJobAfterMarkEffects` is too late (after mark/boot-attachment steps).
- Silent clear notify (empty message) — job success/fail lines already narrate the end.
- Only Jobs, not call-out leaders: user scoped it to jobs; call-out already has the white context highlight + panel "Leader:" label. Class could be reused for call-out later.

## Bug: star only showed after refresh
`notif_jobLeaderChosen` / `notif_jobLeaderCleared` existed but were not in the `notifs` list in `setupNotifications()` (explicit `dojo.subscribe` rows). Handler never ran live; reconnect worked via `gamedatas.jobLeaderId`. Fixed by adding both rows (duration 1). LESSON: a new `notif_*` is not wired until it is listed there — PHP tests can't catch this. (`jobAnnounced` is listed; `notif_jobAnnounced` ok.)

## Watch
- Future in-play Dude/Deed printed Jobs must call `announceJobLeader` after setting `JOB_LEADER_ID`.
- Only unit-tested PHP; JS/CSS/SVG unverified in a live Studio session.
- If a leader is aced mid-job the icon just vanishes with the node; `jobLeaderId` stays until `clearJobState`.
