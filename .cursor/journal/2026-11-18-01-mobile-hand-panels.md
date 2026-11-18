# Mobile play-hand label + Lowball panel stuck open

## WHY

On mobile, the play-hand panel had no label while Lowball did, so the two stacked panels were hard to tell apart. After Gamblin' ended, the Lowball chrome stayed visible because mobile CSS forced `display: flex !important` on `.gambling-hand-row`, beating the inline `display: none` from `hideGamblingHand`.

## What landed

- Added a `Play Hand` label (mobile-only via CSS) inside `#starting-hand-container`
- Toggle class `gambling-hand-row-hidden` when opening/closing Lowball; mobile flex styles only apply when that class is absent
