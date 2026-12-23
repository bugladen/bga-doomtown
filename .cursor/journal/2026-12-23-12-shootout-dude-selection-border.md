# Shootout panel dude selection border (shootoutChooseShooter)

## Ask
At `shootoutChooseShooter`, match the selection border with the others used in the game, and do not highlight the dude's name — just the card.

## Change
- `doomtown.css`: replaced `filter: drop-shadow(...)` on `.dt-shootout-dude.dt-{shooter,casualty,flee,actin}-{selectable,selected}` with the canonical "Call Out solid select" rules (`outline` + `outline-offset: 2px` + soft `box-shadow`, plus `:hover:not(.selected)` cyan brighten) targeting `.dt-shootout-dude-img` and `.dt-shootout-dude-fallback`. Kept `cursor: pointer` on `.dt-shootout-dude`.

## WHY
- Putting `filter: drop-shadow(...)` on `.dt-shootout-dude` (from `2026-12-13-04-booted-shadow-rotate.md`) wrapped both `.dt-shootout-dude-art` and `.dt-shootout-dude-name` in a drop-shadow glow that did not match the solid card-face outline used everywhere else (including `.dt-shootout-attach`, which is a `.dt-card` with `.dt-card-face`).
- Earlier we avoided putting `outline` on `.dt-shootout-dude-art` because `.dt-shootout-dude-booted .dt-shootout-dude-art` has `transform: rotate(90deg)`, which triggers Chromium's `outline × transform` upright-ghost bug.
- `.dt-shootout-dude-img` and `.dt-shootout-dude-fallback` are **children** of the rotating `.dt-shootout-dude-art` with no `transform` of their own — the exact same parent/child relationship as `.dt-card > .dt-card-face` on the board. Painting `outline` + `box-shadow` there rotates cleanly with booted dudes, matches the board card-face select style, and leaves `.dt-shootout-dude-name` unhighlighted.
- Applied across all four panel dude pick classes (`dt-shooter-*`, `dt-casualty-*`, `dt-flee-*`, `dt-actin-*`) since they share that single rule block and all represent shootout panel dude selection.

## Follow-up: unbooted name clearance
- Added `.dt-shootout-dude:not(.dt-shootout-dude-booted) .dt-shootout-dude-name { margin-top: 9px; }` in `doomtown.css`.
- WHY: Booted dudes already have ~16px of vertical clearance below the rotated 78px-tall art inside the 110px wrapper, whereas unbooted dudes only had `margin-top: 4px`, so the 2–3px outline + 2px offset touched the top of the dude's name. `9px` leaves 4–5px of clean gap below the outline without moving booted dude names.
