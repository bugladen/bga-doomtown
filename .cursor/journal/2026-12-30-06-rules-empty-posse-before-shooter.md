# Rules: empty posse does not reach Choose Your Shooters

User asked: if there is no one in the posse, the shootout should not continue to the pick-shooter phase, correct?

Last session implemented Ramiro `_24093`. Leftover there is exactly this hole: discarding the only leader/mark during form still lets formation continue; empty-posse end waits until a Shootout play. Plays-check and sequential pass currently go to `beginChooseShooters` with no `isAnyPosseEmpty()` gate.

## Rulebook

`rulebook.txt` § Ending a Shootout (~1032–1041):

- Only way to end a shootout: empty at least one posse.
- Causes: casualties, sending dudes home, fleeing.
- **As soon as at least one posse is empty, the shootout ends.** Surviving posse wins.
- You cannot bring dudes back in to continue — once empty, it's over.

Sequence: Form Posses → Shootout Plays → Choose Your Shooters (~868–878, ~941). Choose shooters assumes a dude in the posse ("the shooter is the dude in your posse").

If a play/ability empties a posse during Shootout Plays, the fight is already over. Choose shooters never happens. Survivor does **not** get flee (that's only when casualties emptied the posse).

Formation normally cannot leave a posse empty: leader and mark auto-join and cannot be removed with actLeavePosse. Traits like Ramiro discard are the realistic way a posse is empty before plays/shooters.

Chamber another round (~1022): "If there are still dudes in both posses" — empty side never starts another round, let alone shooters.

## Table today

`advanceShootoutPlaysAfterPlay` and flee/casualty paths already end on empty posse. `stShootoutPlaysCheck` / `actShootoutPass` / `actDoneFormingPosse` do not. So if form leaves a posse empty and nobody has a Shootout play, the machine can still land on Choose Your Shooters. User only asked the rules question this turn; do not fix unless they ask.

No code this turn.

## Fix (user hit Choose Shooter with empty posse)

User confirmed the leftover: stuck at pick shooters, empty posse. Implement now.

WHY gate every hop, not only Choose Shooter: rulebook ends the fight *as soon as* a posse is empty. Waiting for shooter pick is how they got stuck (`actChooseShooter` needs a dude in the posse; empty list has no legal click). Ramiro discard during form is the realistic empty-before-plays path; Coachwhip ace of the last opposing dude is the realistic empty-during-Resolution path (24224 test currently expects `'next'` after emptying the mark posse).

Helper `endShootoutIfAnyPosseEmpty($transition)`:
- Requires `SHOOTOUT_ACTIVE` so cleared posses after end do not re-fire.
- Resume hubs (`JOIN_POSSE_24093_RESUME`, `PLAY_REACT_RESUME`) use `'shootoutEnd'`; shootout windows use `'end'`.
- Log "posse is empty" before the hop so the table sees why shooters never opened.

Do **not** add a new Choose-Shooter check state. Plays-check / pass already sit in front of that window; gating those plus form/begin/resolution is enough. Choose Shooter still gets an `'end'` transition and a start-of-`actChooseShooter` guard so a stale empty window cannot demand a dude.

Resolution card states need `'end'` too: `advanceShootoutResolutionAfterPlay` runs while still on the card state (24224), same pattern as Shootout play cards already having `'end'`.

Skip a flee window when an ability/trait emptied the posse (rulebook: flee after empty only if casualties did it).

## Shipped

`endShootoutIfAnyPosseEmpty` on begin/form/plays-check/pass/choose-shooter/resolution. Resume hubs use `shootoutEnd`. Log line before the hop. Coachwhip ace of the last opposing dude now ends instead of returning to Resolution.

Fixture trap: several Resolution suites set `SHOOTOUT_ACTIVE` with only one posse seeded. Empty-check then correctly ended those plays. Seeded the other side with a real Boot Hill dummy so client-state hydration still works and Jessica's Noon Job does not light up from a Town Square opposing dude.

Suite 1289/0. No live Studio table. A table already sitting on Choose Shooter with an empty posse will not hop until that state is left; restart that test table.

Zombie Choose Shooter used to skip to Draw with an empty posse. Now it ends. That was the same hole, quieter.
