# Lowball / shootout: animate gambling-hand discard

## Ask

After Lowball resolves and hands are discarded, animate the visible cards into the discard pile (they were just vanishing via `hideGamblingHand`).

## What shipped (JS only)

- `hideGamblingHand({ toDiscard })` — when `toDiscard`, `removeCards(..., { slideTo: #player-discard })` before tearing down the stock/row. Returns whether a slide ran.
- `notif_gamblingHandsDiscarded` → async + dynamic duration (`null` + `releaseNotifQueue`); awaits the slide, then updates discard counts.
- `onLeavingState('gamblinResolution')` also passes `toDiscard: true` so the leave/notif race still animates (mutation queue; second call is empty).

Same notif is used at shootout round end — both paths get the slide.

## WHY HandStock slideTo, not animateCardToDiscardPile

Same reason as draw-bonus exchange / `cardDiscardedFromHand`: bga-cards owns the gambling-hand nodes. Custom flyer would double-motion or fight the stock. Journal `2026-11-28-18-discard-pile-animation.md` already called out that gambling-hand discard *should* slide this way — the final clear just never did.

## WHY not PHP

`gamblingHandsDiscarded` already carries full discard piles; client had everything it needed. No new payload.

## Not doing

- Opponent fake-origin flights (only the local gambling row is on screen)
- Changing the silent log / `cardsDiscarded` inject path
