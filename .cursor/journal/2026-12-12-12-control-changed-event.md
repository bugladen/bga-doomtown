# EventCardControlChanged + commitCardControlChange

User asked for an event when a card's control value changes, and to wire existing mutators. Follow-up: Deeds may change control too — keep the event card-scoped, not Dude-only.

## What we shipped

`EventCardControlChanged` — every actual ModifiedControl delta (`previousControl` → `control`) on **any** card with control (Dude today, Deed when effects appear). Fields use `cardId` (not `dudeId`).

Central choke in `LocationTrait`:
- `commitCardControlChange($card, $previousModifiedControl, $sourceId)` — Dude: refresh attachments; Deed: persist ModifiedControl as-is; then World sync + queue if changed
- Dude helpers: `addBonusControlToDude` / `setBonusControlOnDude` / `addTurnControlToDude` / `clearTurnControlOnDude`

Wired Dude sites: Allie `_24078`, Sloane Nightfall CP `_24012`, Lawrence `_24081`, `debug_SetControl`, Nightfall `endTurnControlForPlayer`, leave-location `moveCard`, goods trade `moveAttachedGoodsToDude`.

Hub case is a reserved no-op (Miranda still refreshes at mutate time inside commit). Client `dudeControlChanged` stays caller-owned.

## WHY Card (not Dude-only)

User corrected: Deeds have Control / ModifiedControl and will gain mid-game modifiers. A Dude-named event would force a second parallel type later. Same amount-delta shape covers both; Dude-only helpers stay because BonusControl / TurnControl are Dude anatomy.

## WHY ModifiedControl (not printed Control / BonusControl alone)

Miranda and panel totals care about the **effective** CP. TurnControl and goods Control contribute without touching BonusControl. Capturing previous *before* `clearTurnControl()` matters — that helper already nudges ModifiedControl, so reading after clear would miss the delta.

## WHY helpers instead of only queue-at-call-sites

Hand-rolled `$dude->BonusControl += 1; refresh; notify` was the wipe-trap pattern (Allie/Sloane/Lawrence comments). One commit path forces World sync + event the same way `setBountyOnDude` did for bounty.
