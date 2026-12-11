# Job succeeded: log line + EventJobSucceeded

## Ask
User: when jobs succeed there should be an event run and a game log saying so. Mirror of the job-announced work (2026-12-10-03).

## What shipped
- `EventJobSucceeded` (playerId, leaderId, markId, cardId, actionId) + `Events::JobSucceeded` + `EventFactory::createJobSucceededEvent`.
- `JobTrait::announceJobSuccess($leaderPlayerId)`: notif `jobSucceeded`, log `${player_name}'s job ${job_inject_code} succeeds` (plain "job succeeds" if the card can't be loaded), queues the event and `runEvents(true)`.
- Called at the top of the success branch of `stJobResolve`. Both success paths (unopposed via stJobCheckOpposition, shootout win via finishJobAfterShootout) funnel through stJobResolve, so one call site covers everything.
- JS: `jobSucceeded` registered, `notif_jobSucceeded` hydrates cardProperties only.

## WHYs
- Placed BEFORE the posse goes home booted and before `resolveJobSuccess`: reactions to "job succeeds" should see the board as it was and the log should read success -> home -> card effect (ace etc).
- Unlike announceJob I drain immediately (runEvents(true)) — the next steps mutate the board, so the event must resolve first. skipTransitions because stJobResolve drives the state machine.
- Failure path untouched (still the existing "job fails" message; no failed event — not asked for).

## Tests
`_24090_Test` (spy card: event ran once, saw leader still at Town Square, log badge) + fail path asserts no jobSucceeded; EventFactory_Test factory case. Full suite 600 pass. JS not exercised live.
