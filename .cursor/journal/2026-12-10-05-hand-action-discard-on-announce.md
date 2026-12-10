# Hand Action discards on announce (not at resolution)

## What the rulebook says
DT2e 4.8: "you play the card from your hand when you announce it, and then discard the card once it's resolved." Literal reading = discard at resolution. The old code did that (`discardResolvedJobAction` in `finishJobAfterSuccessEffects` / `failJobAndAdvance`), so the card sat in Hand-{id} for the whole Job — visible/clickable in hand mid-job.

## Decision (user's call)
User said: for our case, put it in the discard once costs are paid and it's announced. Deliberate simplification of 4.8 timing, not a rules misread — don't "fix" it back to resolve-time.

## Change
- `JobTrait::discardResolvedJobAction` → `discardPlayedHandAction(Card, playerId)`, called from `FrameworkActionsTrait::payAndTriggerInHandAction` right after `setUsed`, before `EventActionTriggered` is queued.
- Removed the discard calls from job success/fail paths.
- Discard notify log is silent (`''`): "plays X" / "announces the job X" already cover it. Client `notif_cardDiscardedFromHand` still animates hand → discard pile.
- Passes `$owner` (same instance seated in World) to `moveCard` so the World copy sees the new Location.
- JOB_CARD_ID lookups are by id, so the Job pipeline doesn't care that the card is in the discard.
- This also fixes non-Job hand Actions (none implemented yet): old code never discarded them at all.

## Used cleared on Discard / Boot Hill (follow-up, user-approved)
Problem: `setUsed(true)` persists with the card; a discarded Action reshuffled and redrawn was permanently unavailable (and an aced/discarded dude would return Used).
Fix: `DeckTrait::moveCard` calls new `clearUsedAbilities($card)` whenever the destination is `Discard-*` / `BootHill-*`. WHY moveCard: every discard/ace path (EventHub, JobTrait ace, ShootoutTrait attachments, hand-action discard, Nightfall) funnels through it; the other places that call `resetCard()` do so *after* moveCard, and resetCard has no Game handle to queue events.
- Clears Actions + Reacts directly on the passed instance (not `setUsed`, which looks up the owner via the World and could persist a different instance), sets IsUpdated, and queues `EventActionUsed(used=false)` per cleared ability so open hovers drop the strikethrough.
- Consequence in tests: hand Action flow now emits actionUsed true then false and ends Used=false; a discarded Hex emits its own actionUsed(false) (Dave test filters by ownerId instead of index 0).
- Deck/Hand/other moves keep Used (Hand→in play flows rely on it).
- Not covered: cards that leave play to somewhere other than Discard/BootHill (none yet).

## Tests
`_24216_Test`: pay+announce test asserts discard location, one `cardDiscardedFromHand`, notif order, JOB_CARD_ID still set. Resolution test now asserts it does NOT discard (already done at announce).
