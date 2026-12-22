# Shootout confirm hand: fix squished fan after discarding excess cards

## What was wrong

After confirming a shootout draw hand with >5 cards (Stud bonus), `notif_gamblingHand` calls `exchangeGamblingHandCards(discarded, [], hand)`. `HandStock.removeCards(toRemove, { slideTo: discardEl })` animated the unchosen cards out, and because `arrive` was empty, `addCards` never ran. BGA's `HandStock` left the remaining 5 cards with stale/squished overlap (~80% instead of 37%), whereas refreshing the page (or an opponent who didn't discard excess cards) showed the normal 5-card fan.

## What changed

- `modules/js/Setup.js` (`exchangeGamblingHandCards`): when `toRemove.length > 0 && arrive.length === 0`, rebuild the gambling `HandStock` via `await this.rebuildGamblingHandStock(kept)` (with `fromDeck` omitted so cards don't re-fly from the deck) right after the discard slide completes.

## WHY

Rebuilding the stock after `removeCards` finishes preserves the discard-to-pile slide animation while giving `HandStock` a fresh container and `addCards(kept)` layout pass—identical to what a page refresh does.
