# Studio debug: add card to top of draw pile

## Why

User wants a Studio `_debug` to seed the next pull/draw/Lowball without reshuffling. Existing `debug_AddCardToHand` only covers the play hand; cheatin' force covers GamblingHand evaluation, not "this specific printed card comes next."

## Approach

Mirror 7s5s `debug_AddCardToTopOfFactionDeck` + our `debug_AddCardToHand` shape:

1. Resolve class via `getCardClassName` / throw if missing
2. `createCardInLocation` into `Deck-{playerId}`
3. `cards->insertCardOnExtremePosition(..., true)` so it is truly top (raw INSERT alone does not guarantee extreme `location_arg`)
4. `notifyPlayerDeckCount` so the pile icon updates
5. Public DEBUG log with inject code (Studio intentional reveal)

WHY not a DeckTrait `insertCardOnPlayerDeckExtreme` yet: only the debug path needs it today; card effects can grow the helper when a real rule needs top/bottom deck insert + count notify together.

## Harness

Added `MemoryDeck::insertCardOnExtremePosition` (index 0 = bottom, last = top) so the suite can assert `getCardOnTop` after the debug call.

## Studio usage

`debug_AddCardToTopOfDeck(cardCode, playerId)` e.g. `24070`, `1`.
