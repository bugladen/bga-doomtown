# Day / Phase globals + NEW_DAY

## WHY

The board needs a shared Day number and Phase string so players can see where they are in the DT2e day cycle. Setup starts at Day 0 / "Selecting Starting Gang"; the first playable day opens Gamblin' via `NEW_DAY`.

## What landed

- Globals `DAY` (int, default 0) and `PHASE` (string, default `Selecting Starting Gang`) on `Game` / FakeGame; seeded in `setupNewGame`
- `getAllDatas` exposes `day` + `phase`
- State `NEW_DAY` (`stNewDay`) increments Day + sets Phase `Gamblin'`, notifies `newDay`, wired after `DRAW_PLAY_HANDS` (still ends at `END_GAME` until Gamblin' exists)
- Town Square header: 7s sun icon (`img/icons/day.png`) + day number + phase name on the same row as "Town Square"
- Client `updateDayPhaseDisplay` + `notif_newDay`

## Not yet

- Real Gamblin' / Upkeep / High Noon / Sundown phase transitions
