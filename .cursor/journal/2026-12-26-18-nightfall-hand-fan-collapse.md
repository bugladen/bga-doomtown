# Nightfall discard+draw piled the play hand

User screenshot: after Nightfall discard 1 + refill draw, the play hand was a rotated pile (Alleys on top) instead of a fan. Cost overlays still visible. Same look as forcing HandStock inner width to 108px.

## Mechanism (reproduced)

bga-cards HandStock `updateCardPositions` raises overlap when `this.element.clientWidth` is too small for the current card count:

```
realOverlap = cardWidth - ((maxWidth - cardWidth) / (n - 1))
```

The inner `.card-stock.hand-stock` is shrink-wrapped to the fan. Discard/draw animations insert a placeholder that shrinks/grows over 500ms. ResizeObserver sees the dip and tightens overlap. Tighter overlap shrinks the fan, which tightens overlap again.

Poll fixture (`nightfall-hand-poll.html`): 5-card fan, discard 1 with slideTo. Inner width 380 → 178, overlap −40px → −90.5px, then recovered to −40px / 380. User's table did not recover — once overlap nears card width the shrink-wrap locks at ~108px and the fan stays a pile.

Forcing holder/inner to 108px produced the screenshot. Widening again restored the fan (ResizeObserver).

## Why not `width: 96vw`

Gambling-hand CSS already notes width:100% stretched HandStock into a tent. A viewport-wide container would also steal board clicks (`pointer-events: auto` on `.starting-hand-container`).

## Intended fix

Keep a JS min-width on the inner HandStock equal to the natural fan width at the 37% overlap, so the placeholder animation cannot shrink the measured width. Sync it around play-hand add/remove. Mobile LineStock stays untouched.

Do not rebuild the stock on every Nightfall draw — populateStartingHand already refuses remounts because remove→re-add orphans `deleted-*` ids.

## Shipped

- `queueStartingHandMutation` pins the current measure width before the animation and resyncs to the settled fan width after.
- Draw / populate / stock-swap bump min-width to the post-add fan *before* `addCards`.
- `populateStartingHand` also resyncs on the already-mounted early returns, so the next hand show can un-pile a fan that already collapsed.
- Min-width fixture: discard+draw held innerW=381 and overlap=−39.96px the whole way (`bad=0`). Without the pin, the same sequence dipped to 178 / −90.5px.

Studio table was not reachable from this session (login wall). Hard-refresh after SFTP.

Felt right: the gambling-hand "rebuild after discard" fix was the wrong tool here — Nightfall always draws after discard, and remounting the play hand is the deleted-id trap. Holding the measure box is the actual HandStock contract.
