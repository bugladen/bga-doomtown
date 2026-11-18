# Move Your Dude (DT2e 4.6)

## WHY

High Noon needs Movin' as a first-class Noon play. Boot is a cost of the move (exceptions: home→adjacent, Town Square→adjacent except own home). Two states keep Dude pick and destination pick separate for clear UI and cancel paths.

## What landed

- States `HIGH_NOON_MOVE_SELECT_DUDE` (212) / `HIGH_NOON_MOVE_SELECT_DESTINATION` (213)
- `LocationTrait` — play locations, adjacency, Noon boot rule, destination args
- Dude seats at `Home-{id}`, `Town Square`, or `Deed-{deedId}`
- Client: Move Dude button, board highlights, Move (boots) / Move (no boot) confirm
- Regression: `tests/regression/framework/MoveDude_Test.php`
- After move to/from a deed: `refreshDeedControlAfterMove` — highest ModifiedInfluence at the deed controls it; tie or zero → owner. `deedControlChanged` notif updates log, deed color chip, and panel Control totals.
