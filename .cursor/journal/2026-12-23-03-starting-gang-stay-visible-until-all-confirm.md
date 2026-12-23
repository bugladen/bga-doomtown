# Starting gang: keep hired dudes visible while waiting for other players

## Ask

When playerA chooses their starting gang and other players have not yet confirmed, playerA's starting gang should still be visible (previously they disappeared until all players selected their gang).

## What changed (JS only)

- `modules/js/Setup.js`:
  - Added `returnUnpickedStartingHandCards(returnIds = [])` inside `queueStartingHandMutation`. It unselects cards, sets `selectionMode = 'none'`, and removes only `returned_ids` (sliding them to `${playerId}-deck-count` when animations are active), leaving the hired starting gang (and any pending Core deed) visible in `this.startingHand`.
- `modules/js/Notifications.js`:
  - Updated `notif_startingGangConfirmed` to call `this.returnUnpickedStartingHandCards(args.returned_ids)` instead of `this.clearStartingHandStock({ toDeck: true, returnIds })`.
  - Updated `notif_startingGang` (for `isSelf`) to call `this.hideStartingHand()` right after `captureStartingHandCardRects()` so it owns both clearing the stock and hiding `#starting-hand-placeholder`.
- `modules/js/OnLeavingState.js`:
  - Removed `void this.hideStartingHand()` from `case 'chooseStartingDudes':`. WHY: `onLeavingState('chooseStartingDudes')` runs *before* `notif_startingGang`, so calling `hideStartingHand()` there wiped the visible hired gang before `captureStartingHandCardRects()` could run, causing `notif_startingGang` to fall back to flying from the deck icon. Now the visible cards stay in place until `notif_startingGang` captures their live rects, hides the hand, and flies them directly onto the Outfit.
- `modules/php/Game.php`, `modules/php/ArgumentsTrait.php` (+ `tests/harness/FakeGamestate.php`, `tests/harness/FakeGame.php`):
  - Added `isChoosingStartingDudes()` (`getCurrentMainStateId() === States::CHOOSE_STARTING_DUDES`) and `getStartingChoiceHandForPlayer(int $playerId)` (returns hired `Dude`s at `Home-{playerId}` + remaining `Hand-{playerId}` cards).
  - `getCardPropertiesAtHomes()` omits `Dude` cards while `isChoosingStartingDudes()` is true so page refreshes do not leak hired dudes onto the Outfit before all players confirm.
  - `getAllDatas()` returns `0` for `influence`/`control`, the Outfit's starting `Wealth` for `stash`, and `getStartingChoiceHandForPlayer($currentPlayerId)` for `hand` while `isChoosingStartingDudes()` is true.
  - `argChooseStartingDudes()` uses `getStartingChoiceHandForPlayer($playerId)` so a confirmed player refreshing the page still sees their chosen starting gang in their hand fan (with `selectionMode: 'none'`).
  - WHY `getCurrentMainStateId() === States::CHOOSE_STARTING_DUDES` instead of `STARTING_GANGS_REVEALED === 0`: many regression tests jump straight into High Noon / Shootout without running setup, where `STARTING_GANGS_REVEALED` is unset (`0`). State-id check is exact and safe.
  - Added regression test in `tests/regression/framework/ChooseStartingDudes_Test.php`.

## WHY

- Previously, `notif_startingGangConfirmed` called `clearStartingHandStock`, which faded out the hired dudes and destroyed `this.startingHand` immediately, leaving the confirming player with an empty hand and empty Outfit until all players confirmed and `notif_startingGang` fired.
- `notif_startingGang` already calls `captureStartingHandCardRects()` and `clearStartingHandStock()` for `isSelf` right before mounting and flying the hired dudes onto the Outfit, so keeping the hired dudes in `this.startingHand` until `notif_startingGang` both keeps them visible while waiting and gives `animateCardOntoBoard` live rects from their current hand-fan positions.
- `onUpdateActionButtons` returns early when `!isCurrentPlayerActive()`, so becoming non-multiactive does not re-populate or disturb `this.startingHand`.
