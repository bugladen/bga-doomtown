# create-dude skill: folded in the 24090 (Jessica) lessons

User asked: for every session today touching 24090, update the Create Dude skill with what was learned.

Sessions mined (journals 17-21 + transcripts): initial implementation, hand cost overlay, Wanted events, debug_Make/ClearDudeWanted, "do dudes go home after the job" (answer: success only), ace animation/ghost seat fix, EventJobSucceeded.

## What I did
- New `pattern-c.md` (Dude-printed Job + cost modifiers + Wanted events + tests + do-nots). Chose a new pattern file instead of bloating pattern-b because these three topics only apply to Jessica-style cards, and the skill's progressive-disclosure rule says load only matching files.
- SKILL.md: frontmatter, companion table, four rows in "Pick the Right Ability Shape", rulebook reminder.
- checklist 10e-10h + smoke tests; references.md rows for the new framework pieces.

## WHY content was chosen
Kept the WHYs that a future session would be tempted to "simplify": synchronous `startInPlayJob` (auto-mark vs pick state), `bootsLeaderToStart` as a method, `addBountyToDude` as the sole bounty path, `effectiveCost` only-when-different, private full-list `handCostsChanged`, ace via `aceDudeFromPlayByEffect` not casualty path.

Also recorded the live-play bug class (client `notif_cardAced` ghost seat) as a checklist item since PHP tests can't see it.

Docs only; no PHP/JS touched, no tests run.
