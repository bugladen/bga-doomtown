# Action `_24231` — Faster on the Draw

Implementing Faster on the Draw (`_24231`, Action, 6♣, Cost 0):
`Shootout: Give your dude +1 bullets. If they are a Deputy, they become a stud. Give one opposing dude -2 bullets.`

Last session folded Bounty Hunter into the create-action skill. No unfinished 24231 work.

## Shape

Hand **Shootout** Action, same Actin'-free Shootout Plays path as Pinned Down `_24236` / Pistol Whip `_24228`:
- `isShootoutAction() => true`
- Dual panel pick: one of **your** posse dudes + one opposing posse dude (Pistol Whip JS/state shape)
- `actBack()` allowed until confirm; pay + discard on confirm
- State id `4024231` (grepped `States.php`; unused)

Not a Job. Not a Noon Action. Do not route through JobTrait or `payAndTriggerInHandAction`.

## Presence / "your dude"

Rulebook Shootout Plays: a dude must be present in the shootout to be targeted by a Shootout ability. So "your dude" = a dude you control **in your posse**, not any in-play dude. Same reading as Pistol Whip's "your dude in this posse", even though 24231 omits those words.

Unlike Pistol Whip, this card does **not** boot the chosen dude, so **booted** own-posse dudes stay legal. Availability must not copy `_24228`'s unbooted filter.

## Opposing

Opposing-keyword rule 3: Shootout "opposing" = dude in the opposing posse. Filter through `canOpposingShootoutAbilityAffectDude` (Hiding in the Shadows). Own-controller dudes pass that helper, so I can use it on both lists.

## Duration / stats

Rulebook: Shootout abilities last until the end of the shootout.
- Bullets: `addShootoutBulletsToDude` (+1 own, -2 opposing). Clamp at 0 is already in `refreshDudeAttachmentBonuses`. `clearAllShootoutBullets` at shootout end — no per-card global needed.
- Deputy → stud: `markDudeStudUntilShootoutEnd` (Jacqueline / Winchester / Nabbe). Clears in `clearStudUntilShootoutEnd`. Check `hasKeyword('Deputy')` so printed Deputy **and** GrantedKeywords (Tin Star, Bobo) both count.
- Non-Deputy: +1 only, stay printed Stud/Draw.

## WHY not a Condition of my own

Stud-until-end is already a framework list + hover path. A 24231-specific Condition would duplicate Jacqueline's machine.

## Tests to lock

- Booted own dude still available
- Protected opposing dude excluded
- Non-Deputy: +1 / -2, not stud-until-end
- Printed Deputy Draw (Philip `_24066`) becomes Stud
- Granted Deputy on a Draw non-Deputy (Erik `_24070`) becomes Stud
- Shootout end restores bullets and Draw
- Discard on confirm; `actionUsed` true then false

## Shipped

- `_24231` + `Action_24231` + `State_shootout24231` (`4024231`). Transition `'24231'` on `SHOOTOUT_PLAYS`.
- Dual panel pick JS copied from Pistol Whip with 24231 identifiers. Own list allows booted dudes.
- Tests: `tests/regression/dt2/_24231_Test.php` (7 cases). Full suite 1264/0.

## Not verified

Studio table smoke. No live BGA table this turn. Regression covers availability, play, Deputy/granted Deputy Stud, clamp, protection, discard.

## Tiny implementation note

Confirm log says "becomes a stud until the end of the shootout" whenever the chosen dude currently has Deputy, including a printed Stud Deputy (Bass). That matches the printed duration even when the badge type does not change. Fine.

Did not update the create-action skill; user asked to implement the card. Dual-pick Shootout is already documented via `_24228`. A Deputy/Stud shootout note would be the only skill add if they ask later.
