# `debug_SetDealer` Studio helper

## Context
Added `debug_SetDealer(int $playerId)` to `modules/php/DebugTrait.php` (likely motivated by testing Clanton Ranch `_24114`, which gates on `!isDealer`).

## Decisions (WHY)
- **Reuse `dealer` notification**: `Notifications.js::notif_dealer` already updates `this.gamedatas.dealer` and calls `this.updateDealerChip(args.player_id)`. No new notification type needed.
- **Guard `args.ante !== undefined` in `notif_dealer`**: Previously `notif_dealer` ran `this.updateAnteDisplay(args.ante ?? 0)` unconditionally. Lowball explicitly sends `'ante' => 0`, while coin toss and `debug_SetDealer` omit `'ante'`. Guarding `args.ante !== undefined` prevents `debug_SetDealer` from wiping an active ante display if invoked mid-Gamblin'.
- **Do not call `changeActivePlayer`**: Studio debug helpers run mid-state and must not disrupt the state machine or active player.
- **Validate against `loadPlayersBasicInfos()`**: Rejects `<= 0` and unknown player IDs with `UserException(clienttranslate('Invalid player'))`.

## Shipped
- `modules/php/DebugTrait.php` (`debug_SetDealer`)
- `modules/js/Notifications.js` (`notif_dealer` ante guard)
- `tests/regression/framework/DebugTrait_Test.php` (2 new cases)
