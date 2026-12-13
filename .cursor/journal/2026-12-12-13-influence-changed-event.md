# EventCardInfluenceChanged

User asked for an event when a card's influence value changes, wiring existing mutators.

## Approach (WHY)

Mirror `EventCardControlChanged` amount-delta shape (`previousInfluence` → `influence`, `cardId`, `sourceId`).

**Choke point = `refreshDudeAttachmentBonuses`**, not a parallel `commitCardInfluenceChange`. WHY: there is no BonusInfluence / TurnInfluence today — every ModifiedInfluence rebuild goes through refresh (goods attach/detach/trade, Miranda continuous While after CP rebuild, spell/goods leave-play host refresh). Emitting from refresh covers all current paths without inventing unused helpers.

**Not emitted from `commitCardControlChange` separately** — that already calls refresh; a second queue would double-fire. Control keeps its own commit-time queue because control precursors (Bonus/Turn) mutate *before* refresh and refresh alone cannot see the pre-clear TurnControl delta correctly without the caller capturing `previous`.

**Card-scoped name** (not Dude-only): matches control event naming; only Dudes have ModifiedInfluence today, but Goods print Influence that folds into the host Dude.

**Skip discard / Boot Hill**: same WHY as Miranda ability log — leave-play already has discard/ace notifies; InfluenceChanged there is noise for reacts.

## Thread sourceId

`refreshDudeAttachmentBonuses(Dude, int $sourceId = 0)` — commitCardControlChange / setBountyOnDude / attachGoods pass through so Miranda unlock from Allie CP grant carries Allie's id when available.

## Shipped

- `EventCardInfluenceChanged` + `Events::CardInfluenceChanged` + factory + hub no-op case
- Emit from `refreshDudeAttachmentBonuses` when ModifiedInfluence changes (skip discard/Boot Hill)
- Callers pass sourceId: commit (control path), setBountyOnDude, attachGoodsToDude, ace/discard sidekick host refresh, moveAttachedGoodsToDude → commit with goods Id
- Tests: `CardInfluence_Test`, EventFactory case; Miranda/Control/Goods suites still green
- world-events.mdc exemplar row updated

## Unfinished / watch

No BonusInfluence helpers yet — when a card grants permanent influence outside refresh precursors, add a commit helper like control rather than mutating ModifiedInfluence by hand.
