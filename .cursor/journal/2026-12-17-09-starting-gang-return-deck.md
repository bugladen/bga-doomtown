# Starting gang: animate unpicked cards back to Draw deck

## Ask

When a player confirms their starting gang, animate the unpicked candidates flying back into the Draw deck (they currently vanish via `clearStartingHandStock`).

## Orientation

- Server already `moveCard`s unpicked → `Deck-{id}` in `actChooseStartingDudes`.
- Private `startingGangConfirmed` clears HandStock with no `slideTo`; deck count is not refreshed on confirm (only on `startingChoiceHand` staging).
- Exemplar: lowball `hideGamblingHand({ toDeck… })` / HandStock `slideTo` — stock owns the nodes; do not WAAPI-clone.

## Plan

1. PHP: include `returned_ids` + `deckCount` on `startingGangConfirmed`; `notifyPlayerDeckCount` for public icon.
2. JS: `clearStartingHandStock({ toDeck, returnIds })` — fade hired, `slideTo` `#${id}-deck-count` for returned; dynamic notif duration.
3. Regression: assert payload on private confirm.

## WHY HandStock slideTo (not animateCardToDiscardPile-style flyer)

Same as gambling-hand discard / hand→discard: bga-cards owns the starting-hand nodes. Custom flyer would double-motion.

## What shipped

- PHP `actChooseStartingDudes`: `returned_ids` + `deckCount` on private `startingGangConfirmed`; `notifyPlayerDeckCount` for public icon.
- JS `clearStartingHandStock({ toDeck, returnIds })`: fade hired / pending Core, `slideTo` `#${playerId}-deck-count` for returned; returns whether a slide ran.
- `notif_startingGangConfirmed`: dynamic duration (`null` + `releaseNotifQueue`); updates deck count after the slide.
- Regression asserts returned_ids ⊆ deck, exclude hired, deckCount matches, public playerDeckCount fires.

## WHY fade hired before slide

If both stay in the fan, sliding only the returnees while selected linger looks muddled. Drop hired first so the flight is clearly "the rest go back into the deck."

## WHY not animate on onLeavingState

Private confirm already drains the stock while other players may still be choosing. Leave of `chooseStartingDudes` is all-players-done cleanup; stock is empty. Sliding without `returnIds` would wrongly send hired faces toward the deck if anything were left.

## Not doing

- Opponent fake-origin flights (they never see the candidate hand)
- Flying hired dudes onto the Outfit here (public `startingGang` still places them)
