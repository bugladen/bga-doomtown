# Shootout hand under the shootout panel

User: shootout hand should have a greater z-index than the shootout panel.

Last notes today: Harry `_24073` Job, Hattie skill fold, debug card ids, shootout presence Q&A. Live table 1029000 is on "prepare your shootout hand" (Job Shootout, Harry).

## Why the wrapper's 200 did nothing

`.starting-hand-wrapper` is `position:fixed; z-index:200`. That number looks like it already beats `.dt-shootout-overlay` (`z-index:40`). It does not, because the wrapper lives inside `#starting-hand-placeholder`, and that placeholder is `position:relative; z-index:2`. Positioned + non-auto z-index creates a stacking context. The 200 only competes *inside* the placeholder. Against the overlay, the whole hand layer paints at 2.

7s5s never put a z-index on `._7sfs-hand-placeholder`, so their wrapper's 100 actually floats. Doomtown added placeholder `z-index: 2` (probably to sit above the board in flow) and accidentally trapped the floating hand.

Play hand and shootout/Lowball hand share that wrapper (`#gambling-hand-row` is a child). User said "shootout hand"; lifting only `#gambling-hand` would still lose, because the row's z-index 3 cannot escape the same trap. Raising the placeholder lifts both hands, which is what you want during prepare / plays / resolution anyway.

## Fix

Placeholder `z-index: 200` to match the wrapper. Overlay stays 40. Confirm overlays stay 10000. Soul Blast FX is on `document.body` at 80 — overlap with the bottom fan is unlikely; left it.

Did not lower the overlay. 40 exists so the panel covers streets / Town Square.

## Verified locally

Fixture with real `doomtown.css` DOM (placeholder → wrapper → gambling-hand-row, overlay z=40) and the panel stretched down over the fan:

- placeholder computed z-index 200, overlay 40
- `elementFromPoint` on the overlapping card: HAND
- same point with placeholder forced back to 2: PANEL (the old bug)
- restored 200: HAND again

First probe said PANEL even while the cards were visibly on top: `.gambling-hand-row` is `pointer-events: none` and only `.bga-cards_card` turns events back on. Fake cards inherited none, so hit-testing fell through to the panel. Real shootout cards are `bga-cards_card`.

Studio table 1029000 is still on prepare-hand. IDE browser is not logged in; computer-use screenshots only see the primary monitor. Hard-refresh after SFTP `uploadOnSave`. Deleted the throwaway preview.

No PHP, so no regression suite.
