# Action `_24220` — The Stakes Just Rose

User: `/create-action 24220`. Last notes today: Sun in Yer Eyes `_24221` + skill fold (`2026-12-30-10`–`11`). Unrelated.

## Card

JPG + stub: Clubs 3, Cost 0, Neutral, qty 2. Text: *Shootout: One of your dudes joins your posse and becomes a stud.*

Hand Shootout Action, same Plays path as Pinned Down `_24236`. Not a Job. Not a Resolution.

## Presence exception

Rulebook p.24: a dude outside the shootout can be the target of a Shootout ability if it brings that dude into the shootout. So this is the join-from-outside case, not "your dude in this posse" (`_24231`).

## Nearby + boot, not Pinto-from-anywhere

The printed text has **no** `(moving if necessary)`, `(from any location)`, or `(without booting, even if booted)`. `_24132` / `_24171` / Pinto print those waivers when they apply. Default posse join (rulebook Form Posses + `getPosseJoinInfo`) is:

- At the shootout location: join without booting, even if already booted
- Adjacent: must be unbooted, boot, then move in
- Adjacent and already booted: cannot join
- Farther than adjacent: cannot join

WHY not reuse Pinto/`joinDudeToPosseByAbility` alone: that helper moves from anywhere and never boots. Using it here would let a dude across town join unbooted.

Resolution order: boot if adjacent (same `persistDudeBooted` + `SHOOTOUT_JOIN_BOOTED_IDS` as `actJoinPosse`), then `joinDudeToPosseByAbility` for move / Private bounty / posse list / `EventDudeJoinedPosse`, then `markDudeStudUntilShootoutEnd`.

## Become a stud

Shootout duration. `markDudeStudUntilShootoutEnd`, not `ModifiedShooter`. Already-Stud dudes stay legal: joining still changes the game; the stud clause is skipped if it cannot apply. An already-Draw dude at the location is a real stud change.

## UI

The chosen dude is **not yet** a panel posse member. `.cursor/rules/shootout-panel-select.mdc` keeps board seats for that. Highlight `#card-{id}` via `applyActinDudeHighlights`, do not light panel nodes. Show the shootout panel anyway so the fight stays visible. `actBack` until confirm; discard on confirm.

## Ramiro

`joinDudeToPosseByAbility` fires `EventDudeJoinedPosse`. Pinto hops `openPending24093Window(RESUME_24093_SHOOTOUT_PLAYS)` after Used. Same hop here, after the Stud grant so a paid Ramiro is Stud in the posse.

## Tests to lock

- Scanner: Shootout Plays only
- At-location booted own dude legal; already in posse illegal; adjacent unbooted legal; adjacent booted illegal; far (Home-102 vs shootout at Home-101) illegal
- Confirm joins, Stud-until-end, discard, `actionUsed` [true, false]
- Adjacent join boots + moves
- Draw dude becomes Stud; shootout end restores printed Draw
- Back leaves card in hand
- Ramiro join opens 24093 window

## Shape

One GameState `4024220` (grepped `States.php`; unused). `'24220'` on `SHOOTOUT_PLAYS`.

## Shipped

`_24220` + `Action_24220` + `State_shootout24220` (`4024220`). Transition `'24220'` on `SHOOTOUT_PLAYS`. JS board-seat pick (dude not yet in the panel). `recordShootoutJoinBooted` on ShootoutTrait because `setPosseIds` is protected — first adjacent-join test failed calling it from the card.

Suite 1317/0 (7 card cases). States integrity green.

## Leftovers

- No live Studio table this turn. JS board highlights and Confirm/Back are wired; not clicked in a browser.
- Prevent-boot Reacts (`_24158` / `_24167`) are still stubs. They matter for Form Posses, not for this ability join.
- Skill fold landed in `2026-12-30-14` (corrected join, not the first nearby+boot guess).
- ~~`joinDudeToPosseByAbility` still moves from anywhere and never boots. Do not call it alone for a card that omitted those parentheticals.~~ Superseded 2026-12-30: see `2026-12-30-13`. Ability join now uses that helper alone.
