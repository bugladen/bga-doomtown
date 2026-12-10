# Job announced: log line + EventJobAnnounced

## Ask
User: game log must state when a job is announced, and an event must run saying a job was announced.

## What shipped
- `EventJobAnnounced` (playerId, leaderId, cardId, actionId) + `Events::JobAnnounced` + `EventFactory::createJobAnnouncedEvent`. Informational, no hub mutation (same shape as EventDudeJoinedPosse).
- `JobTrait::announceJob($playerId, $leaderId, Card $jobCard, $actionId)`: notif `jobAnnounced`, log `${player_name} announces the job ${job_inject_code}` (hydrates `card` for hand Jobs), then `world->queueEvent` (no runEvents).
- `payAndTriggerInHandAction`: for Jobs calls `announceJob` then `announceJobLeader`; the `actionCardPlayed` notif now has an EMPTY message for Jobs (still sent — client uses it for the fly animation + stash).
- JS: `jobAnnounced` registered + `notif_jobAnnounced` hydrates cardProperties (log-only otherwise).

## WHYs
- Rulebook Jobs step 1 is "Announce the job ability" — that's the moment, before leader/mark/posse. Log order is now: (silent play anim) -> announces the job X -> chooses Y to lead X.
- Silenced the "plays X" line for Jobs: otherwise "plays Mugging" + "announces the job Mugging" back to back is noise. Non-job hand Actions keep "plays".
- Queue only, no runEvents in announceJob: the caller's existing `runEvents(false)` drains FIFO, so JobAnnounced runs before ActionTriggered (which queues the Transition to the mark state). Cards listening for "when a job is announced" therefore see it before the mark steps. Running it with skipTransitions inside announceJob would have been fine too but splits the drain for no gain.
- Queued before `addCardToWorld($owner)` is fine: event is serialized in DB; by drain time the owner card is in the world.

## Test gotcha
`World::buildWorld()` does `$this->cards = []` when not yet built, so ad-hoc spy cards added via `addCardToWorld` before the first `queueEvent` get wiped. The spy test calls `$game->world->buildWorld()` first.

## Watch
- Future in-play Dude/Deed printed Jobs must call `announceJob` (and `announceJobLeader`) too.
- JS not exercised in a live Studio session.
