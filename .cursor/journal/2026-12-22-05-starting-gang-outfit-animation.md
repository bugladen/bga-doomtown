# Starting gang: animate hired dudes onto Outfit

## Ask

After starting gang is chosen, animate moving the starting gang to the outfit location.

## What changed (JS only)

- `modules/js/Utilities.js`:
  - Extended `animateCardOntoBoard(card, fromRect, toEl, options = {})` with optional `{ fromDeck: boolean }`. When `fromDeck` is true, the flyer starts scaled down (`max(0.35, min(fromW/cardW, fromH/cardH, 1))`) and translucent (`opacity: 0.4`) and expands to full size (`scale(1)`, `opacity: 1`) on arrival — the mirror of `animateCardToDiscardPile`. Existing 3-arg callers (`playDeed`, `recruitDude`, `attachGoods`, `attachSpell`) are unaffected.
- `modules/js/Setup.js`:
  - Added `captureStartingHandCardRects(excludeIds = null)` to snapshot viewport rects of starting-hand cards into `this._startingGangFromRects` before the stock is cleared.
  - Called `captureStartingHandCardRects(returnIdSet)` inside `clearStartingHandStock` whenever `options.toDeck === true` and animations are active (including the edge case where `returned_ids` is empty because every candidate dude was hired).
- `modules/js/Notifications.js`:
  - Switched `startingGang` registration from fixed `['startingGang', 1000]` to dynamic `['startingGang', null]` with `this.releaseNotifQueue(played ? 150 : 1)` in `finally`.
  - Updated `notif_startingGang` to mount all hired dudes onto the Outfit first, hide all arriving `toEl` nodes up front, and fly them in with a 90ms stagger via `animateCardOntoBoard`.
  - Origin selection: for the current player, uses the snapshotted starting-hand rect (`fromDeck: false`) when available; for opponents, spectators, or reconnect between confirm and reveal, falls back to `#${playerId}-deck-count` (or `#overall_player_board_${playerId}`) with `fromDeck: true`.

## WHY

- Public placement of starting gangs is intentionally deferred until all players confirm (`2026-11-16-06-defer-starting-gang-announce.md`), whereas the confirming player's `startingHand` is cleared immediately in private `notif_startingGangConfirmed` (`2026-12-17-09-starting-gang-return-deck.md`). Snapshotting viewport rects during `clearStartingHandStock` bridges that gap without leaking board placement early or keeping stale `HandStock` nodes around.
- Hiding all arriving `toEl`s before starting the staggered `Promise.all` prevents dudes 1..N from popping into view on the Outfit before their flight starts.
- Dynamic queue duration prevents `playHand` (initial 5-card draw) or the next player's `startingGang` from overlapping a 5+ dude reveal, and avoids wasting 1000ms on instant-replay / 0-dude zombie players.
