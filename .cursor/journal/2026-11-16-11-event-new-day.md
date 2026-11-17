# EventNewDay on NEW_DAY

## WHY

Cards need a per-day lifecycle hook (reset once-per-day flags, day-start text). 7s5s fires `EventNewDay` from `stDawnNewDay` then drains via a dedicated events state; Doomtown mirrors that for `NEW_DAY`.

## What landed

- `world/events/EventNewDay` with `dayNumber`
- `Events::NewDay` + `EventFactory::createNewDayEvent`
- `stNewDay` queues the event after Day/Phase update + notify
- `NEW_DAY_EVENTS` (`stRunEvents`) between `NEW_DAY` and `GAMBLIN`
