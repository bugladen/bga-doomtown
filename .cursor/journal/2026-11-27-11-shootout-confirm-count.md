# Shootout prepare hand: Confirm count

## Ask

As cards are selected/deselected in `shootoutPrepareHand`, show how many are selected on the Confirm Hand button.

## Change

`refreshShootoutPrepareHandButtons()` in `Setup.js` — label is now `Confirm Hand (${selected}/5)` via `_()` + `.replace`, same i18n pattern as starting-dudes title.

## WHYs

**`n/5` not just `n`.** Confirm already gates on exactly 5; showing the target makes the disabled state self-explanatory (especially after Select All with draw-bonus extras).

**Reuse refresh path.** `onSelectionChange` and the Select All toggle already call `refreshShootoutPrepareHandButtons()`, so no extra wiring — just change the label string when the bar rebuilds.

**Client-only.** Same as Select All — selection is local HandStock state until Confirm POSTs.

## Context from prior

Continues 2026-11-27-09-shootout-select-all (Select/Deselect All grey toggle on the same screen).
