# Move select Dude: unsplay location

## Ask
After Confirm in `highNoonMoveSelectDude`, unsplay the location where that Dude sits.

## WHY
Players open a deed/Outfit fan to reach a tucked mover. Keep the fan open while clicking / re-picking so the selection outline stays readable. On Confirm, collapse before destination highlights so the board isn’t under a stale fan.

## Where
`PlayerActions.js` `onSelectMoveDude`: resolve selected Dude → `closest('.dt-location-stack')` → `closeLocationStackSplay` (also folds nested goods), then `actSelectMoveDude`. Town Square has no location stack → no-op.

## Deliberate
- Confirm, not click-select — corrected from first pass (click collapsed too early).
- Do not force-open anything; only close if there is a parent stack.
