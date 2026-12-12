# debug_MakeDudeWanted

**Superseded 2026-12-12:** renamed to `debug_AddBounty(cardId, amount=1)` — see `2026-12-12-07-debug-add-bounty.md`. Stacking on already-wanted is now allowed (Miranda bounty thresholds); Became-wanted still only on 0→positive.

User asked for a Studio debug fn to make a Dude wanted and make sure the right event fires.

## Decisions / WHY

- Routes through `addBountyToDude` (ShootoutTrait), the documented single path. Setting `$dude->Bounty` directly would skip `EventDudeBecameWanted` (hub notify + Jessica `_24090` hand-cost recount).
- Became-wanted fires only on the 0 -> positive edge, so an already-wanted dude is rejected with a UserException instead of silently stacking bounty and not firing. A debug tool that "succeeds" without the event would defeat its purpose.
- Signature `(cardId, bounty = 1)`; no playerId because the controller is read from the dude (unlike boot/unboot, which take the actor).
- `runEvents(true)` drains immediately; skipTransitions because debug runs mid-state.
- Also sends `dudeBountyChanged` (same shape as the Private-shootout path) so the bounty chip/log updates on the client; `dudeWantedChanged` comes from the hub only.
- sourceId = 0 (framework/debug, no card).

## Tests
`DebugTrait_Test`: asserts dudeWantedChanged(wanted=true) -- which only the hub emits from EventDudeBecameWanted -- plus private handCostsChanged (Jessica 10 -> 9), drained queue, no transitions, rejection paths. I can't spy the queued event class directly since the debug fn drains it; the hub notify is the observable proof.

Studio usage: `debug_MakeDudeWanted(cardId, 1)`.

## debug_ClearDudeWanted(cardId) (follow-up)

Mirror: zero bounty, persist, re-add to World, queue `EventDudeNoLongerWanted` (bounty = what was lost, source 0), drain, send `dudeBountyChanged` with bounty 0. Rejects non-wanted dudes for the same reason as the Make fn (no edge = no event). WHY hand-rolled persist: no production bounty-removal path exists (only leaving play, handled by EventHub resetCard), so there was no shared helper to call. If a real removal rule appears (e.g. a card that removes bounty), promote this into a `removeBountyFromDude` next to `addBountyToDude` and make the debug fn call it. Updated the EventDudeNoLongerWanted doc comment to mention it.
