# shootoutPrepareHand: Sort by Rank & Sort by Suit buttons

## What changed
- `modules/js/Setup.js`:
  - `refreshShootoutPrepareHandButtons()` now adds two `color: 'secondary'` minor buttons: **Sort by Rank** (`actSortShootoutHandByRank-btn` → `sortShootoutHandByRank()`) and **Sort by Suit** (`actSortShootoutHandBySuit-btn` → `sortShootoutHandBySuit()`), disabled when `cards.length <= 1`.
  - `clearShootoutPrepareHand()` and `refreshShootoutPrepareHandButtons()` both clean up both new button IDs.
  - Added `getSortedShootoutHand(cards, mode)`, `sortShootoutHandByRank()`, `sortShootoutHandBySuit()`, and shared `sortShootoutHand(mode)`.
  - `showShootoutPrepareHand()` now pre-sorts `hand` by rank and chains `sortShootoutHandByRank()` after `showGamblingHand(hand)` so both fresh entry (when `notif_gamblingHand` already drew cards in deck order) and page reload default to rank-sorted order.

## WHY
- Rebuilt the stock via `queueGamblingHandMutation` + `rebuildGamblingHandStock(sorted)` rather than mutating DOM nodes or calling `removeCards`+`addCards` directly, because `createGamblingHandStock()` has no `bga-cards` `sort` comparator and `HandStock` fan geometry stays clean on full rebuild.
- Captured and re-applied `selectedIds` across the rebuild (with `onSelectionChange` temporarily silenced during the loop) so players who already selected some cards don't lose their selection when sorting to inspect the rest of their hand.
- Skipped the rebuild when `current` is already in the target order to avoid unnecessary flicker on repeat clicks.
- Used Aces low (`1`..`13`), `Spades → Hearts → Clubs → Diams` (matching `PokerHand::SUITS`), and Jokers (`null` rank/suit) at the end (`99`) so runs, pairs, and flushes stay contiguous.
