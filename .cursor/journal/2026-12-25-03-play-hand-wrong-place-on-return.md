# Play hand appears over the street after coming back to the table

User screenshot: fan of play-hand cards (Sherman Mortgage in front) sitting on the street, with the home pile icons and Outfit +3 production badge peeking out on the left. Asked why this happens "sometimes" when they come back to the screen.

## What the screenshot actually shows

This is the play-hand HandStock fan, not a board splay. The +3 is the Outfit production badge; the red/brown pips at the far left are the deck/discard/Boot Hill icons. The fan is parked on the street instead of docked at the bottom of the viewport.

Healthy layout (seen live on table 1029000): `#starting-hand-wrapper` is `position: fixed; bottom: -50px`. The in-flow placeholder sits between Town Square and `#player-streets`. If the wrapper loses floating (`starting-hand-not-floating` → `position: relative`), the same fan paints in that placeholder and overflows onto the street. That matches the screenshot.

## Why "come back to the screen"

Two layout systems fight, and both re-evaluate when the page becomes visible again:

1. **Our dock.** `updateStartingHandFloating()` only runs on `resize` and `showStartingHandOnce`. `isStartingHandMobile()` is true when `innerHeight <= 500` (landscape). The game lives in BGA tableview's iframe, so `innerHeight` is the iframe viewport, not the monitor. A short iframe, Studio chrome, or a transient 0-height while the tab/monitor is away can park the hand in flow. CSS also has `@media (max-height: 500px)` forcing `position: relative !important`. If the viewport recovers without a `resize` that re-runs the JS dock, `starting-hand-not-floating` can stick.

2. **bga-cards HandStock floating.** The lib treats `#starting-hand` as a holder and, via IntersectionObserver, adds `.hand-stock.floating` (`position: fixed` at the bottom) when less than 65% of the holder is visible. Hidden tabs often report intersection 0. That is a second dock on top of ours.

Minimize/restore of the live table did **not** reproduce the screenshot. Crossing the 500px height breakpoint and restoring **did** wreck the fan (cards piled at the bottom) because `swapStartingHandStockIfNeeded` rebuilds HandStock ↔ LineStock. Reload restored BugLaden0's fan, so the live table was healthy again after that.

## Not done

User asked why, not to fix. A real fix would: re-run the dock on `visibilitychange`/`pageshow`; ignore bogus 0-size viewports; stop treating a short iframe as "mobile" so aggressively; and make the HandStock↔LineStock swap restore overlap after the container has a real width.

I resized and reloaded their live Studio table while diagnosing. Left it on BugLaden0 High Noon with a healthy fan. Don't poke that table again unless asked.
