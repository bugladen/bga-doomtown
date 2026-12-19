# Hunter Protections (`_24123`) — Controller Noon Boot: boot a CP-less dude here, +2 bounty, +1 permanent CP

## Printed text (verified against `24123.jpg`)
**Private.** `Controller Noon, Boot:` Boot your dude without a control point at this location. Raise their bounty by 2. They get 1 permanent control point.
Stats from the art: Diams 7, Cost 3, Control 1 (blue chip), Production +1. The stub already matched, so no constructor changes.

## Shape decision
Single-step dude picker, modeled on `_24112` (Yan Li's Tailoring), not the two-step modal of `_24113` / `_24116`. WHY: there's no give-or-remove choice and no printed mode, so a Mode state would be dead UI. The picker and Confirm/Back chrome are reused as-is.

## Interpretations (the rules team may want to confirm these)
- **"without a control point" = `ModifiedControl <= 0`**, not printed `Control === 0`. WHY: "control point" describes what the dude has *now*. Permanent `BonusControl` or attachment CP means it already has one. Using printed Control would let a dude that got CP from an earlier `_24123` back into the picker.
- **"your dude" = `ControllerId`** (the Actin' player), not `OwnerId`. Matches the rule that controller, not owner, uses deed abilities.
- **Dude must be unbooted** to be a legal pick. "Boot your dude" can't boot an already-booted dude.
- **Eligible set is limited to this deed's seat** (`Deed-{id}`). The text says "at this location", so it doesn't reach adjacent deeds.

## Resolve order (WHY)
1. `EventCardBooted` for the deed (cost) and the dude (effect), queued together and drained once. Same as `_24012`'s dude boot. EventHub writes one "boots" log line per card, so no manual boots message.
2. Reload the owner. Find the matching `Action_24123` by `Id` on the reloaded owner, then `setUsed`. This is the `_24114` stale-`$this` trap: calling `setUsed` on the pre-boot instance leaves World/DB with `Used=false`.
3. `addBountyToDude(+2)`. Goes through `setBountyOnDude`, so the Wanted edge and `EventDudeBountyChanged` fire.
4. `addBonusControlToDude(+1)`. This is permanent `BonusControl`, the same as Allie `_24078`. `TurnControl` would be wrong because the text doesn't say "until Nightfall".
5. Notifies: `dudeBountyChanged` and `dudeControlChanged`. `EventHub` deliberately does not notify on `EventCardControlChanged` (it's reserved for future hub sync), so the explicit `dudeControlChanged` is required for the CP badge and panel totals.

Each mutation reloads the target from the DB first, to avoid stale-instance wipes after `runEvents`.

## Files
- `modules/php/cards/dt2/_24123.php` (`IHasActions`, `ActionTrait`, `Action_24123`)
- `modules/php/cards/dt2/actions/Action_24123.php`
- `modules/php/States/dt2/State_highNoon24123.php` (`4024123`; `CHOSEN_ACTION` lookup because `Quantity = 2`)
- `modules/php/States.php` (`HIGH_NOON_24123 = 4024123`, unique per grep + `States_Integrity_Test`)
- root `states.inc.php` (`"24123"` on both `HIGH_NOON` and `HIGH_NOON_ACTIN_CHOOSE_ACTION`)
- `modules/php/FrameworkActionsTrait.php` (`transitionToChosenNoonAction`)
- `modules/js/OnEnteringState.dt2.js`, `OnUpdateActionButtons.dt2.js`, `OnLeavingState.dt2.js`
- `tests/regression/dt2/_24123_Test.php` (6 cases, all passing)

## Test fixture note
Mahogany "Jackson" (`_24095`) has no printed control, so it serves as the CP-less dude. The test asserts `ModifiedControl === 0` as a precondition, so a fixture change fails loudly instead of silently passing.

## Pre-existing failure (not from this change)
`tests/regression/dt2/_24112_Test.php` fails: "Printed stats" expects `Control 2`, but `_24112.php` has `Control = 1` and `Production = 1`. The art (`24112.jpg`) reads Control 1 / Production +2, so the stub's Production and the test's Control are both suspect. I did not touch `_24112` because it is out of scope. The whole suite is otherwise 759/760.

## Open
- Confirm the "without a control point" reading (ModifiedControl vs printed Control) with the rules team if it matters for a Dude that gained CP from another source.
