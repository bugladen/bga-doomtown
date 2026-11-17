# Gamblin' end → Production begin

## WHY

After Lowball resolution reacts drain, cards need a Gamblin'-end hook before the day moves into Production. Production likewise needs a phase-begin event window before collecting Ghost Rock — same begin/drain pattern as `GAMBLIN_PHASE_BEGIN`.

## What landed

- `EventGamblinPhaseEnd` / `EventProductionPhaseBegin` + factory + `Events` constants
- Flow: `GAMBLIN_RESOLUTION_EVENTS` → `GAMBLIN_PHASE_END` → `GAMBLIN_PHASE_END_EVENTS` → `PRODUCTION_PHASE_BEGIN` → `PRODUCTION_PHASE_BEGIN_EVENTS` → `PRODUCTION_PHASE`
- `stProductionPhaseBegin` sets `PHASE_PRODUCTION` and notifies `phaseChange`
- `PRODUCTION_PHASE` is a stub (advances to `END_GAME` until collection lands)

## Not yet

- Deed / other-card production (outfit collection landed in 2026-11-17-08)
- Upkeep / High Noon after Production
