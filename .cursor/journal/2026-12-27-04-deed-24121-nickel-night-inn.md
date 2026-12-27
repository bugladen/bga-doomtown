# _24121 Nickel Night Inn

User: `/create-deed 24121`.

Yesterday/today: Mount Moriah `_24120` spell-cost Pattern A, skill fold-in, then a rules Q&A that deed→adjacent-deed Noon moves boot. Nothing leftover.

## Art / stub / DTDB

JPG + DTDB agree with the stub: Private • Saloon. Cost 4 / Control 1 / Production 2. 6 of Diamonds. Illustrator Kamila Szutenberg. Quantity 2.

Printed: *Controller Noon, Boot: Boot a dude with a value of 3 or less at a nearby location.*

Stub Text already matches. No OCR swap this time.

## Ability shape

Pattern B single-step picker. Mirror Hunter Protections `_24123` (boot deed + chosen dude) and Mayor's Office `_24105` nearby filter.

"a dude" — no your / opposing / nearby-dude wording beyond "at a nearby location". Any controller.

Nearby = this deed seat or an adjacent location (DT2e glossary). In-town: Town Square, adjacent street Home/deeds. Opponent Home is not nearby. Out of Town is not printed on this card; if it were, nearby would be only this seat.

Value: read `Dude::getValueForCardEffect($game, $owner->ControllerId)`, not raw Rank / ModifiedValue. Tusk `_24154` +5 applies only when the Inn controller is opposing the host. Cattle Market +3 at that seat can push a printed 1 over 3.

Boot as effect: skip already-booted dudes. Rulebook Boot cannot turn a card that is already sideways. `_24012` / `_24123` already gate on `!$dude->Booted`. Offering a booted target would Boot the Inn and then fail the effect.

Boot cost + boot effect both go through `EventCardBooted`. No extra "boots" message.

Single-step: Confirm on the picker resolves immediately. No TargetDudeId stash. Quantity 2 so `findAction()` matches `CHOSEN_ACTION` first (`_24123` / `_24114`).

Saloon is a targeting tag. Printed Text is the Noon Boot, not a Saloon loaded rule.

## Outcome

Shipped Pattern B single-step picker.

- `_24121` now `IHasActions` + `Action_24121`.
- Nearby filter copied from `_24105`: seat or `areLocationsAdjacent`. Any controller.
- Unbooted only. Value via `getValueForCardEffect`.
- Resolve queues two `EventCardBooted` (Inn + dude), reloads, `setUsed` on the reloaded Action, `advanceHighNoonAfterPlay`.
- State `4024121` / `highNoon24121`. Hub keys on High Noon and Actin choose. JS reuses actinDude Confirm/Back.

Tests: `tests/regression/dt2/_24121_Test.php`. Full suite 1130 / 0.

Felt straightforward. The only real traps were value-for-card-effect (Tusk / Cattle Market) and not offering already-booted dudes. Studio table not played this turn — no BGA session up, so JS was syntax-checked and mirrored from `_24123` rather than clicked through.

## Not doing

- `__wakeup` while Studio testing.
- Skill fold-in was asked next (journal 05).
