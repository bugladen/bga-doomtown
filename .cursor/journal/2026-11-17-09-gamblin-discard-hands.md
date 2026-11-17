# Discard Lowball hands after GAMBLIN_RESOLUTION

## WHY

DT2e: once Lowball is decided, everyone discards their draw hands and retrieves their play hands. The client was still showing the Lowball row after resolution.

## What landed

- `finishGamblinResolution` discards each `GamblingHand-{id}` into `Discard-{id}` and notifies `gamblingHandsDiscarded` (full discard piles for icon counts)
- Client: `hideGamblingHand` clears the stock + hides the Lowball row; wired from the notif and `onLeavingState('gamblinResolution')`
- Regression: resolution suite asserts empty gambling locations + discard notif

## Not yet

- Animate cards into the discard pile (count update only)
- Pot payout still outstanding from earlier Gamblin' notes
