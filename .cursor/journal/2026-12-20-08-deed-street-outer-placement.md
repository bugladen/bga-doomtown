# Deed Street Outer Placement (Left & Right)

## What changed
- **`modules/js/Utilities.js`**:
  - `placeDeedOnStreet(card, side)` now passes `{ prepend: side === 'left' }` to `ensureLocationStack`.
  - `ensureLocationStack(boardSlot, anchorCard, options = {})` uses `boardSlot.prepend(stack)` when `options.prepend` is truthy and `boardSlot.appendChild(stack)` otherwise.
- **`modules/php/Game.php`**:
  - `getCardPropertiesOnStreets()` now sorts each street's rows by `location_arg` ascending (innermost `1` → outermost `N`) before serializing, so `setupStreetCards` on page reload/reconnect reproduces live play order (`[leftN ... left1] [Outfit] [right1 ... rightN]`).
- **`modules/php/FrameworkActionsTrait.php`**:
  - Added `getNextStreetOrder(string $location): int` returning `max(location_arg) + 1`.
  - Updated `placeBuiltDeed()` and `actChooseCoreDeedSide()` to use `getNextStreetOrder($location)` (`actChooseCoreDeedSide` previously passed `$playerId` as `location_arg`, which broke adjacency/reload order once a second deed was built on that side).
- **`tests/regression/framework/BuildDeed_Test.php`**:
  - Added regression test verifying outer placement on both left and right streets and monotonic ordering after discarding an inner deed.

## WHY
- `.street-deeds-left` uses `display: flex; justify-content: flex-end;`, so `appendChild` inserted new left-side deeds between existing deeds and the Outfit instead of on the outer left edge. Prepending on `'left'` and appending on `'right'` makes both sides grow outward from the Outfit, matching `LocationTrait::getStreetLocationSequence()`.
- Using `max(location_arg) + 1` instead of `countCardsInLocation() + 1` prevents order collisions when an inner deed is discarded and another deed is later built on the same side.
