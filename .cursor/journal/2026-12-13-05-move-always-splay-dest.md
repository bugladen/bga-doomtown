# Move: always unsplay origin, splay destination

## Ask
When a Dude moves to a location, unsplay the location he is moving from and splay the location he is moving to.

## WHY (changed from 2026-12-09-06)
Old `followDeedSplayOnDudeMove` only transferred when (1) origin was still splayed and (2) both ends were deeds. That conflicted with High Noon Move Confirm (`2026-12-13-02`), which collapses origin before the move notif — so destination never opened. User now wants the camera to always follow: close from, open to, for any location stack (deed or Outfit). Town Square still has no stack → only origin closes when leaving a stack.

## Where
`Utilities.js`:
- Renamed/replaced → `followLocationSplayOnDudeMove(fromStack, toStack)` — no flags
- Removed `isDeedLocationStack` (only existed for the conditional gate)
- `animateDudeMove` + `notif_moveDude` fallback call the new helper after place/refresh

## Deliberate
- Always open destination even if origin was tucked (job moves, TS→deed, Home→deed)
- Still close origin explicitly so cross-street / OOT transfers don’t leave a remote fan
- Flyer `toRect` still measured after open so clone lands on the splayed seat
