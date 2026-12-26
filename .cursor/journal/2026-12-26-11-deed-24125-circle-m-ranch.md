# _24125 Circle M Ranch

User: `/create-deed 24125`.

Last work today was Tommy `_24067` (cheatin'-reveal raise) plus the create-dude skill fold-in. Previous deed work in this repo already settled Confirm-only Controller Noon on Clanton Ranch `_24114`.

## Art / stub / dtdb

Stub already had the right numbers. First JPG glance swapped the bottom skulls (3 vs 2); dtdb is Control 1, Cost 3, Production 2. Same Cost↔Production trap the skill warns about. Keywords Private • Ranch. In-town (no Out of Town). 8 of Diamonds. Illustrator David Hueso.

Printed: *Controller Noon, Boot: If you have 3 or fewer cards in your hand, draw a card.*

Rulebook p. 2: play hand is usually referred to as "your hand"; draw hand is the poker hand. Count `Hand-{pid}`, not `GamblingHand` / `PlayHand`.

## Ability shape

Confirm-only Pattern B, same UX as `_24114`:
- No target picker
- Gate the "If you have 3 or fewer cards" in `isAvailableToPlayer` so Actin' is not a dead-end boot
- Gate also on being able to draw (deck or discard nonempty). Empty deck reshuffles discard (`playerDrawCard`). If both piles are empty, the printed effect cannot happen — do not offer Boot.

WHY gate empty piles: resolve re-checks `isAvailableToPlayer` before Boot. If we offered the action and then threw after Boot, the deed would already be rotated. Availability must be a real legal set.

Draw notifies follow Tusk `_24154` / Philip `_24066`: private `drawCard` with inject codes + hand props, public `message` that names the deed, then `notifyPlayerDeckCount`. Boot stays `EventCardBooted` only.

Ranch keyword is constructor-only. Cattle Market already counts other Ranch deeds.

No nearby. No opposing. No duration — drawing is immediate.

Quantity 2, Unique per owner. `findAction()` matches `CHOSEN_ACTION` like `_24114`.

## Outcome

- `_24125` is `IHasActions` + `Action_24125` confirm-only, state `4024125` / `highNoon24125`.
- Availability: unbooted controller, play hand ≤ 3, deck or discard nonempty.
- Resolve: `EventCardBooted` → reloaded `setUsed` → `playerDrawCard` → Tusk-style draw notifies.
- Tests: `tests/regression/dt2/_24125_Test.php` (7). Full suite 1074 / 0.

Felt right: cloning `_24114` and swapping the Dealer gate for hand-size + can-draw. The gambling-hand case is the one that would catch a later "count every Hand-* pile" cleanup.

## Not doing

- Pattern A continuous CP/value — none printed
- `__wakeup` while Studio
- Skill update unless asked
- Live table this turn. No Studio session to click Actin'; regressions cover street discovery, Confirm resolve, and Nightfall Used.
