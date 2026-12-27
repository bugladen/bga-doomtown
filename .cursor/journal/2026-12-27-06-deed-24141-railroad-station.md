# _24141 Railroad Station

User: `/create-deed 24141`.

Last work: Nickel Night Inn `_24121` nearby low-value boot, then skill fold-in. Nothing leftover.

## Art / stub / DTDB

Vision swapped Cost and Control on first glance (said Cost 1 / Control 3). Calibrated against Nickel Night Inn `_24121.jpg` (layout: top circle = Control, bottom-left = Cost, bottom-right Production skull). JPG + DTDB + stub agree: Private. Cost 3 / Control 1 / Production 2. King of Diamonds. Illustrator Cristian Chihaia. Quantity 2.

Printed: *Controller Noon, Boot: Move your dude from this location to another location (without booting).*

Stub Text already matches. Flavor "Lane Healey" matches DTDB.

## Ability shape

Pattern B Controller Noon Boot. Closest code: Asakichi Cooke `_24015` (pick a dude at this seat + destination, never boots the dude) and Mustang `_24155` (deed/goods Boot cost + same destination list).

Rulebook p.21 Example 1 is this card almost verbatim: *"Noon, Boot: Move your dude."* Via card effect:
- A **booted** dude can still be chosen and moved.
- An **unbooted** dude stays unbooted.
- Normal §4.6 boot-as-move-cost does not apply.

"your dude" = ControllerId of the acting player (deed controller, already gated by CardAction). Opponent dudes standing here are illegal.
"from this location" = `Deed-{id}` seat only. Do not invent nearby.
"another location" = any other `getAllPlayLocations()` seat (TS, homes, other deeds). Adjacency does not matter. Same list as `_24015` / `_24155`. `willBoot` always false.

UX: one GameState (`4024141`), dude highlight + destination highlight + Confirm. Asakichi already does this without a second state. Two-step Back would help only if we stashed TargetDudeId; not needed here because Confirm is atomic and Boot happens on resolve.

Availability: deed unbooted, at least one of your dudes at the seat (booted OK), at least one destination (always true once the seat exists). Empty dude set would Boot into a dead-end.

Resolve: validate first → EventCardBooted on the deed → moveCard without touching Booted → moveDude notify → refreshDeedControlAfterMove → reload + setUsed → advanceHighNoonAfterPlay. One cardBooted. No extra boots message.

Quantity 2: findAction honors CHOSEN_ACTION.

## Outcome

Shipped Pattern B single-state pick-dude + destination.

- `_24141` now `IHasActions` + `Action_24141`.
- Eligible: your dudes at `Deed-{id}`, booted included (p. 21 Example 1). Opponent dudes here and your dudes elsewhere are out.
- Destinations: every other play location, `willBoot` false. No nearby filter.
- Resolve validates first, boots the deed via `EventCardBooted`, `moveCard` without touching Booted, `moveDude` + `refreshDeedControlAfterMove`, reloaded `setUsed`, `advanceHighNoonAfterPlay`.
- State `4024141` / `highNoon24141`. Hub keys on High Noon and Actin choose. JS reuses Asakichi dude+destination chrome without the discard step.

Tests: `tests/regression/dt2/_24141_Test.php`. Full suite 1138 / 0.

Felt straightforward because Asakichi and Mustang already solved via-effect move. The real traps were OCR swapping Cost/Control, and remembering booted dudes stay legal. Studio table not played — no BGA session / browser tab up, so JS was syntax-checked and mirrored from `_24015`.

## Not doing

- `__wakeup` while Studio testing.
- Inventing EventDudeMoved. Existing Noon moves (`_24015`, `_24155`) notify `moveDude` + `refreshDeedControlAfterMove`. Follow that unless a later card needs a world event.
- Skill fold-in was asked next (journal 07).
