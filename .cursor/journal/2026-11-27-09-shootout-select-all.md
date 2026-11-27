# Shootout prepare hand: Select / Deselect All

## Ask

Grey toggle at `shootoutPrepareHand` to select/deselect all cards in the player's shootout (gambling) hand.

## Change

Client-only in `Setup.js`:

- `onToggleShootoutHandSelection()` — if every card selected → `unselectAll()`, else `selectCard` each
- `refreshShootoutPrepareHandButtons()` adds `actToggleShootoutHandSelection-btn` with `color: 'secondary'` (BGA grey)
- Label flips: Select All ↔ Deselect All based on whether selection covers the whole stock
- Cleared in `clearShootoutPrepareHand` with the other prepare-hand buttons

## WHYs

**No PHP / act\*.** Selection is already local HandStock multi-select; Confirm / Draw Bonus still POST the selected ids. A server toggle would be pointless and racey.

**`secondary` not custom CSS.** StatusBar only exposes `primary | secondary | alert`; secondary is the grey chrome already used for Nightfall "Keep Hand". Matches "colored grey" without inventing a fourth button style.

**No `selectAll` on bga-cards.** Same pattern as 7s5s: programmatic `selectCard` while mode is `'multiple'` (mode-gated — see 7s5s duel selectCard journal). Loop `getCards()`.

**Dynamic label.** One button that renames is clearer than two always-visible buttons; refresh already rebuilds the bar on every selection change so the flip stays in sync when the player clicks cards manually.

**Placement.** Toggle first, then optional Draw Bonus, then Confirm. Helper before commit actions.

## Not done / watch

Selecting all with draw-bonus extras (>5 cards) leaves Confirm disabled until the player trims to 5 — intentional; Confirm still gates on exactly 5.
