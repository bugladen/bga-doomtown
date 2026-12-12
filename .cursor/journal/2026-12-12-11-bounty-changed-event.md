# EventDudeBountyChanged + setBountyOnDude

User asked for events when a Dude becomes Wanted and when bounty changes, and to wire all bounty mutations through them.

## Already existed

`EventDudeBecameWanted` / `EventDudeNoLongerWanted` — Wanted **status** edges only (0↔positive). Hub → `dudeWantedChanged` + private `handCostsChanged` (Jessica).

## New

`EventDudeBountyChanged` — every actual amount delta (`previousBounty` → `bounty`). WHY separate: Miranda `_24082` and any "While bounty ≥ N" / amount-keyed React need 1→2 while already Wanted; re-firing BecameWanted would lie about status.

## Central path

`ShootoutTrait::setBountyOnDude($dude, $bounty, $sourceId)`:
1. no-op if unchanged
2. persist + refresh attachments + World wipe-trap sync
3. queue BountyChanged, then BecameWanted or NoLongerWanted on edges

`addBountyToDude` = thin += wrapper. `debug_SetBounty` calls setBountyOnDude. Leave-play EventHub capture queues BountyChanged + NoLongerWanted (same order).

## WHY not hub-refresh on BountyChanged

Miranda still refreshes **at mutate time** inside setBountyOnDude — ModifiedBullets must be correct before the client log/badge. Hub case is a reserved no-op for future amount-keyed UI that is not a Wanted edge.

## Docs

world-events.mdc exemplar + edge-vs-amount note; create-dude pattern-c / checklist / references / SKILL / pattern-a.
