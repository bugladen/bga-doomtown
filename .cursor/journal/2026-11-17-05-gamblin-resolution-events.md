# Gamblin' resolution events loop

## WHY

Cards can React after Lowball resolves (Dealer set / hands revealed). Same drain pattern as `NEW_DAY_EVENTS` / `GAMBLIN_EVENTS`: queue a typed event, then `stRunEvents` before the next phase.

## What landed

- `EventGamblinResolution` (`dealerId`, `handRanks`)
- `GAMBLIN_RESOLUTION` → queues event → `GAMBLIN_RESOLUTION_EVENTS` (`stRunEvents`)
- Flow: `GAMBLIN` confirm → resolve/compare/Dealer → resolution events → (Upkeep placeholder)

## Not yet

- Actual card React handlers / cheatin’ window
- Upkeep transition after `endOfEvents`
