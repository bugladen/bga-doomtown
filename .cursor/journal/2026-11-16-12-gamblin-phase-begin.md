# EventGamblinPhaseBegin

## WHY

Cards need a Gamblin'-start hook (before ante / Lowball), same role as 7s5s `EventPlunderPhaseBegin` / `EventPhaseDawnBeginning`. The interactive `GAMBLIN` state stays multiactive for ante, so phase-begin + drain sit in front of it.

## What landed

- `EventGamblinPhaseBegin` + `Events::GamblinPhaseBegin` + factory
- `GAMBLIN_PHASE_BEGIN` (`stGamblinPhaseBegin`) queues the event
- `GAMBLIN_EVENTS` drains, then existing `GAMBLIN` ante / Lowball
- Flow: `NEW_DAY_EVENTS` → `GAMBLIN_PHASE_BEGIN` → `GAMBLIN_EVENTS` → `GAMBLIN`
