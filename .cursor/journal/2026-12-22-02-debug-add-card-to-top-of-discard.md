# `debug_AddCardToTopOfDiscard`

Added `DebugTrait::debug_AddCardToTopOfDiscard(string $cardCode, int $playerId)` to create a card by printed code on top of `Discard-{playerId}` and refresh clients via `cardDiscardedFromDeck`.

## WHY

- `createCardInLocation` inserts at default position, so we call `insertCardOnExtremePosition($card->Id, $discard, true)` (same pattern as `debug_AddCardToTopOfDeck`) to guarantee `getTopCardInPlayerDiscard($playerId)` / `getCardOnTop($discard)` returns the newly created card.
- Reused `cardDiscardedFromDeck` with `'card'`, `'card_inject_code'`, and `'discard' => $this->getCardPropertiesInPlayerDiscard($playerId)` so `notif_cardDiscardedFromDeck` updates the player's discard pile count/preview UI immediately without needing any client-side changes.
- Added 3 regression cases in `tests/regression/framework/DebugTrait_Test.php` (happy path on top of existing discard, unknown card code, invalid player).
