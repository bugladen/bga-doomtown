# Animate Nightfall Draw Card From Deck

## Ask

At the end of the day (Nightfall), when a card is discarded, ensure that the replacement card coming from the deck is animated.

## What changed (JS only)

- `modules/js/Notifications.js`:
  - Changed `drawCard` notification registration from fixed `['drawCard', 500]` to dynamic `['drawCard', null]`.
  - Converted `notif_drawCard` to `async` with `try ... finally { this.releaseNotifQueue(played ? 150 : 1); }` wrapping the entire body (including early returns so the BGA notif queue can never stall).
  - Looked up `#${playerId}-deck-count` (guarded by `getBoundingClientRect().width > 0` so pre-pile debug calls degrade cleanly) and passed `{ fromElement: deckEl }` to `this.startingHand.addCards([card], addSettings)`.

## WHY

- `NightfallTrait::stNightfallRefill()` already emits `cardDiscardedFromHand` (from `actNightfallDiscard`, dynamic queue + `{ slideTo: discardEl }`) followed by private `drawCard` notifs for each refilled card.
- Previously `notif_drawCard` called `this.startingHand.addCards([card])` fire-and-forget (`void add()`) with no `fromElement`, so drawn cards popped into the hand instantly instead of sliding from the deck.
- Dynamic queue duration (`['drawCard', null]`) ensures the deck→hand slide finishes cleanly after the discard slide and before `nightfallHandRefill` / `playerDeckCount` / subsequent Nightfall transitions. Also benefits any other `drawCard` emitter (e.g. Tusk `_24154`).
