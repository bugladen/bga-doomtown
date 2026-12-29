# Action `_24238` — Bounty Hunter

Implementing Bounty Hunter (`_24238`, Action, 8♣, Cost 2):
`Noon: A 2-stud Gunslinger token enters play at a wanted dude's location and calls out that dude, who cannot refuse.`

Last session folded Winchester `_24160` into the create-good skill. No unfinished Bounty Hunter work.

## Shape

Non-Job hand Noon Action, same Actin' merge as Belligerence `_24223` / Hiding in the Shadows `_24226`:
- `RequiresLeaderSelected = false` — no chooseLeader. The Gunslinger *is* the callout leader, and it does not exist until after pay + target pick.
- Pay/discard on announce, then `EventActionTriggered` → `'24238'` target GameState (`4024238`).
- Card is already discarded, so no `actBack()`. `findAction()` reads `JOB_CARD_ID` / `JOB_ACTION_ID`.
- JS reuses `showHighNoon24223` / `actSelectActinDude`.

Not a Job. Do not route through JobTrait.

## Callout reuse

After the target is locked:
1. Spawn `_24261` at the wanted dude's location, controlled by the player who played Bounty Hunter.
2. Stage `CALL_OUT_LEADER_ID` = token, `CALL_OUT_MARK_ID` = wanted dude.
3. `announceCallOutIssued`.
4. Skip `HIGH_NOON_CALL_OUT_RESPOND` and go to `SHOOTOUT_BEGIN` — printed "cannot refuse", same skip as a booted mark.

WHY reuse CALL_OUT_* + `stShootoutBegin`: Bass Reeves `_24077` already proved refusal/accept/posse seeding should stay one machine. Bounty Hunter is even simpler because refuse is illegal.

Need a Noon spawn helper. `spawnGunslingerTokenInPosse` requires an active shootout side; `spawnGunslingerTokenInJobLeaderPosse` requires a forming job. Neither fits "enters play at a location, then issues a Noon callout". Token stays out of a posse until `stShootoutBegin` seeds leader+mark. Removal still belongs to `_24261::handleEvent(EventShootoutEnded)`.

## Judgment calls (to lock in code + tests)

- **Opposing only.** Printed text says "a wanted dude", not "opposing". Bass user ruling (2026-12-25) was opposing because calling out your own dude does not make sense. Extra reason here: `stShootoutBegin` treats leader controller vs mark controller as two sides. A self-callout would seed a same-player shootout. Exclude `ControllerId === acting player`.
- **Home is legal.** Rulebook 4.9 card-effect callouts may ignore the "not at their home" Noon restriction. Token enters *at* that location, so same-location is satisfied after spawn. Printed "cannot refuse" overrides the home boot-and-refuse option.
- **Booted wanted dude is legal.** Already cannot refuse; still a wanted mark.
- **No leader requirement on the playing player.** Cost is Ghost Rock, not a dude. A player with no dudes in play can still play this if an opposing wanted dude exists.

## Zombie trap from 24226

`State_highNoon24226::zombie` calls `isAvailableToPlayer` after the card is already discarded, which HandAction fails (not in hand). Do not copy that. Zombie should pick the first remaining eligible wanted dude, or `advanceHighNoonAfterPlay` if none.

## Token spawn note

Existing shootout spawn notify has an empty log message. Harry's job spawn logs "brings Gunslinger into play booted". Noon spawn should log entry with inject code so the table sees the token before the callout line.

## Shipped

- `_24238` + `Action_24238` + `State_highNoon24238` (`4024238`). Transitions `'24238'` on `HIGH_NOON` and `HIGH_NOON_ACTIN_CHOOSE_ACTION`.
- `ShootoutTrait::spawnGunslingerTokenAtLocation` — Noon entry, unbooted, not in a posse yet. Shootout/job spawners left alone.
- Callout: token is leader, wanted dude is mark, `callOutAccept` → `SHOOTOUT_BEGIN`. Log line `${mark} cannot refuse this callout`.
- JS: `highNoon24238` reuses Belligerence dude-select chrome.
- Tests: `tests/regression/dt2/_24238_Test.php` (7 cases). Full suite 1257/0.

## Used-on-discard reminder

First test failure was asserting `Used` after announce. Hand Actions set Used, then `moveCard` to discard clears Used so a reshuffled copy is not permanently Used. Assert `actionUsed` true then false, same as Mugging.

## Not verified

Studio table smoke. No browser session against a live BGA table this turn. Regression covers Actin' list, pay/discard, home mark, forced shootout seed, and token removal.

## Open if the rules team disagrees

Opposing-only is a judgment call. If they want "any wanted dude" including your own, the shootout machine cannot keep two-sided posses for a same-controller leader and mark — that would need a new path, not just widening the target list.
