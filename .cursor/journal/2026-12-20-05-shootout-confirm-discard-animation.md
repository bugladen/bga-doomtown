# Shootout confirm hand: animate unchosen cards to discard

## What was wrong

In `ShootoutTrait::actConfirmShootoutHand()`, the private `gamblingHand` notification only sent `hand`, `deckCount`, and `label` — no `discarded` or `discard` arrays. On the client, `notif_gamblingHand()` therefore skipped `exchangeGamblingHandCards()` and fell through to `showGamblingHand(hand, { fromDeck: true })`. When a player had >5 cards (Stud bonus) and confirmed 5, `showGamblingHand()` removed the entire fan without animation and re-added the 5 kept cards flying in from the deck, while unchosen cards vanished without sliding to the discard pile and the local discard badge wasn't updated.

## What changed

1. `modules/php/ShootoutTrait.php` (`actConfirmShootoutHand`):
   - Captures `$discardedProps` before `moveCard` (same pattern as `actUseDrawBonus`).
   - Sends `'discarded' => $discardedProps`, `'discard' => $this->getCardPropertiesInPlayerDiscard($playerId)`, and `'locked' => true` in the private `gamblingHand` notification.
   - Calls `notifyCardsDiscarded()` right after `notifyPlayer('gamblingHand', ...)` to match `actUseDrawBonus`.
2. `modules/js/Notifications.js` (`notif_gamblingHand`):
   - Moved `updateDiscardCountDisplay(currentId, args.discard)` to run **after** `await this.exchangeGamblingHandCards(...)` so the discard pile count/Tippy updates once cards arrive at `${playerId}-discard` (matching `notif_gamblingHandsDiscarded` and `notif_startingGangConfirmed`).
   - Guarded the mid-prepare selection re-wire (`wireShootoutPrepareHandSelection` / `refreshShootoutPrepareHandButtons`) with `!args.locked`. WHY: `actConfirmShootoutHand` calls `setPlayerNonMultiactive` after notifying, so while the synchronous `gamblingHand` notif runs, `_shootoutPrepareHandActive` is still true; without `!args.locked`, confirming a hand would briefly re-enable multi-select and Confirm/Select All buttons before the state update clears them.
3. `tests/regression/framework/ShootoutRound_Test.php`:
   - Extended the >5 and exact-5 confirm-hand tests to assert `gamblingHand` carries `discarded`, `discard`, and `locked: true`.

## WHY reuse `exchangeGamblingHandCards`

`exchangeGamblingHandCards(discarded, drawn, hand)` already handles `drawn = []`: it unselects, sets selection mode to `'none'`, removes only the `discarded` cards via `HandStock.removeCards(toRemove, { slideTo: discardEl })`, leaves the 5 kept cards in place in the fan, and skips the draw loop. No new animation path or stock teardown needed.
