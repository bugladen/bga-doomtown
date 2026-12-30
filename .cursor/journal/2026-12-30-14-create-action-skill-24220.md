# create-action skill: fold in The Stakes Just Rose `_24220`

User: update the Create Action skill with anything learned implementing 24220.

Last notes: 24220 ship (`2026-12-30-12`) then the ability-join ruling (`2026-12-30-13`). This is skill-only. The skill must teach the **corrected** join, not the first nearby+boot guess.

## What is actually new

Copying `_24231` ("your dude" = in posse) or Form Posses (`getPosseJoinInfo`) would have been the bug. The first 24220 ship did both of those mistakes until the ruling.

1. **"Your dude … joins your posse"** is a presence exception (rulebook Shootout Plays). The dude is outside the shootout; the ability brings them in. Do **not** apply `_24231`'s "must already be in your posse."
2. **Ability join is Cards Rule All.** Do just what the card says. Form Posses nearby / adjacent boot is the formation procedure, not a tax on later ability joins. Missing `(moving if necessary)` / `(from any location)` / `(without booting)` does **not** re-impose formation rules. Pinto/Carter parentheticals are reminders.
3. Call `joinDudeToPosseByAbility`: move if needed, keep current boot state, Private bounty, `EventDudeJoinedPosse`. Do **not** call `getPosseJoinInfo`, `persistDudeBooted`, or record `SHOOTOUT_JOIN_BOOTED_IDS`.
4. **Board seats, not panel.** The chosen dude is not yet a panel posse member (`shootout-panel-select` out of scope). `applyActinDudeHighlights` / `#card-{id}`. Still show the shootout panel. Panel-only stays the habit when the target is already in a posse.
5. After join, if the text also says become a stud: `markDudeStudUntilShootoutEnd` **before** `openPending24093Window(RESUME_24093_SHOOTOUT_PLAYS)`. Same hop as Pinto. Apply Stud first so a paid Ramiro is Stud in the posse.
6. Already in a posse is illegal. Booted / adjacent / far own in-play dudes stay legal unless the card names a location or a boot.
7. `setPosseIds` is protected. Do not add a public join-boot helper for ability joins.

## What I will not change

- PHP / tests. User asked skill only.
- Do not rewrite the Shootout section as if 24220 were the first hand Shootout Action. 24236 stays single-target canonical.
- create-good already documents `joinDudeToPosseByAbility` for Pinto / La Quema. Action skill should point at that helper rather than invent a second join path.
- `_24171` Shadow Walk / similar stubs should reuse 24220.

## Shipped

SKILL.md, pattern-hand.md, wiring.md, references.md, checklist.md. No PHP/tests.
