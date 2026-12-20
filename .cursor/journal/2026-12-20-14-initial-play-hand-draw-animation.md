# Initial play-hand draw animation before Lowball

## Ask

Animate the initial 5-card draw hand right before Lowball.

## What changed (JS only)

- `modules/js/Setup.js`:
  - `showPlayHand(handOrArgs, options = {})` forwards `fromDeck: !!options?.fromDeck` into `showStartingHand`.
  - `showStartingHandOnce(args)` passes `{ fromDeck: !!args?.fromDeck }` to `populateStartingHand`.
  - `populateStartingHand(cards, options = {})` slides cards from `#${playerId}-deck-count` using `this.startingHand.addCards(wanted, { fromElement: deckEl }, 75)` when `fromDeck` is true and the deck element exists.
- `modules/js/Notifications.js`:
  - Changed `playHand` notification registration from `['playHand', 500]` to dynamic `['playHand', null]`.
  - Made `notif_playHand` `async`, awaiting `this.showPlayHand(hand, { fromDeck: true })` and calling `this.releaseNotifQueue(150)` in `finally`.

## WHY

- Mirrors `2026-12-20-02-lowball-draw-animation.md` (`showGamblingHand` / `notif_gamblingHand`): 75ms stagger from the deck icon gives a crisp deal without chaining full 500ms slides sequentially.
- Dynamic queue duration (`['playHand', null]`) ensures the initial play-hand deal completes before BGA processes the `gamblin` state transition and `notif_gamblingHand` Lowball draw.
- Gated behind `{ fromDeck: true }` so reconnect/setup and High Noon state-entry `showPlayHand` calls stay instant.
