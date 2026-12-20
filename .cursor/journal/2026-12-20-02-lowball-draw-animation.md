# Lowball / shootout: animate gambling-hand draw from deck

## Ask

When the Lowball hand is drawn from the deck, animate the cards.

## What shipped (JS only)

- `showGamblingHand(handOrArgs, { fromDeck })` and `rebuildGamblingHandStock(cards, { fromDeck })` in `modules/js/Setup.js` — when `fromDeck` is true and `#${playerId}-deck-count` exists, pass `{ fromElement: deckEl }` and `shift = true` to `this.gamblingHand.addCards(...)` so each card slides sequentially from the deck pile into the gambling hand fan.
- `notif_gamblingHand` in `modules/js/Notifications.js` passes `{ fromDeck: true }` to `showGamblingHand(hand, { fromDeck: true })`. The notif was already registered with dynamic duration (`['gamblingHand', null]` + `releaseNotifQueue(150)`).

## WHY

- Mirrors `exchangeGamblingHandCards` (`fromElement: deckEl`, `shift = true`) and `hideGamblingHand({ toDiscard: true })`: `bga-cards` owns the stock nodes, so native `addCards` animation avoids double-motion.
- Gated behind `{ fromDeck: true }` so reconnect/setup (`Setup.js`), state entry (`OnEnteringState.js`, `OnUpdateActionButtons.js`), public reveals (`notif_lowballHandReveal`, `notif_shootoutHandReveal`), and mobile/desktop stock swaps (`swapGamblingHandStockIfNeeded`) stay instant.
- Also applies to shootout draw hands since they share `notif_gamblingHand`.

## Follow-up: speed up draw stagger

- Changed `addCards(..., shift)` from `true` to `75` (ms) in `showGamblingHand`, `rebuildGamblingHandStock`, and `exchangeGamblingHandCards` (`modules/js/Setup.js`).
- WHY: in `bga-cards` 1.x, `shift = true` chains each card's 500ms slide sequentially (~2.5s for a 5-card Lowball hand), which felt sluggish. Passing a numeric `shift` (75ms) overlaps the slides into a crisp ~800ms deal while still reading as individual cards pulled from the deck.
