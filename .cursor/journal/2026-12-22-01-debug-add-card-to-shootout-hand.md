# `debug_AddCardToShootoutHand`

Added `DebugTrait::debug_AddCardToShootoutHand(string $cardCode, int $playerId)` to create a card by printed code directly in `GamblingHand-{playerId}` and refresh the player's private shootout hand row via the existing `gamblingHand` notification.

## WHY

- Shootout hands reuse `GamblingHand-{playerId}` and `notif_gamblingHand`. Sending the full current `hand` array in `gamblingHand` with `'label' => clienttranslate('Shootout')` lets `notif_gamblingHand` update `this.gamedatas.gamblingHand`, re-render the row, and automatically re-wire `wireShootoutPrepareHandSelection()` / `refreshShootoutPrepareHandButtons()` when `_shootoutPrepareHandActive` is true, without needing any client-side changes.
- Also passed `'card' => $card->getPropertyArray($this)` alongside `'card_inject_code'` so the debug log badge has hover metadata immediately.
- Added 3 regression cases in `tests/regression/framework/DebugTrait_Test.php` (happy path + unknown card code + invalid player); all 30 tests pass.
