# Action `_24221` — Sun in Yer Eyes

User: `/create-action 24221`. Last notes today: Point Blank `_24257` + skill fold (`2026-12-30-08`–`09`). Unrelated.

## Card

JPG + stub: Clubs 3, Cost 0, Neutral, qty 2. Text: *Shootout: Target dude in this shootout gets -2 bullets or becomes a draw. You may spend 1 ghost rock to give both effects to that dude.*

This is a **hand Shootout Action**, same Actin'-free Shootout Plays path as Pinned Down `_24236`. Not a Job. Not a Resolution.

## Shape I am shipping

One GameState `4024221` (grepped `States.php`; unused):
- Panel pick of any dude in the shootout (own or opposing). Presence: must be in the shootout.
- After the pick, mode buttons: `-2 bullets` / `Become a draw` / `Both (1 Ghost Rock)` when stash ≥ 1 and both-mode is legal.
- `actBack()` until a mode is chosen. Pay + discard on confirm.

WHY mode buttons instead of a second GameState: the printed choice is the caster's, not the opponent's. Point Blank needed a second state because the opponent chooses. Here one round-trip is enough, and Back still returns to Shootout Plays without discarding.

WHY not fold "both" into `getTotalGhostRockCost`: the 1 GR is optional. Availability must stay true at 0 stash.

## "Becomes a draw"

There is no Draw counterpart to `SHOOTOUT_STUD_UNTIL_END`. Dave all-Draw is round-scoped and posse-wide. Rabbit's Sweeping Snare `_24241` still prints "becomes a draw" but is a stub, so this card needs the framework helper.

I am adding `SHOOTOUT_DRAW_UNTIL_END` + `markDudeDrawUntilShootoutEnd`, same lifetime as Stud-until-end (cleared only in `clearShootoutState`, not on chamber). Skip a hover Condition: this grant starts during Shootout Plays, panel already open — same as Rattler `_24094`. Board/hover still follow `getDudeCurrentBulletType()`.

Last-applied wins between Stud-until-end and Draw-until-end. WHY: Jacqueline/Winchester "becomes a stud" and this "becomes a draw" are both duration overrides. If both lists could apply, a Stud-until-end dude would ignore "becomes a draw", and Jacqueline's Condition backup on the board badge would keep painting Stud. Marking Draw therefore drops the Stud list entry and clears `_24103` Condition. Marking Stud drops the Draw list entry. Dave all-Draw still wins for the round.

## Legality

Rulebook: if no part of an ability changes the game, it cannot be used. Per dude:
- `-2` only if `ModifiedBullets > 0` (clamp-to-zero on a 0-bullet dude is a no-op)
- `become a draw` only if effective type is not already Draw (Dave all-Draw counts)
- `both` only if stash ≥ 1 **and** both of those would change the game (user 2026-12-30 later: if only one option is available, hide "Both (1 Ghost Rock)")
- Target list = dudes in either posse that pass `canOpposingShootoutAbilityAffectDude` **and** have at least one legal mode
- Booted dudes stay legal (card does not boot)
- "Target dude" is not "opposing", so own posse is legal — same as Pinned Down

## Tests to lock

- Scanner: Shootout Plays only
- Own dude legal; Hiding excludes opposing; Nightfall not required if helper is the existing one — still assert protection
- Draw dude with 0 bullets excluded
- Each mode, both pays 1 GR, both rejected at 0 stash
- Illegal mode rejected
- Back leaves card in hand
- Shootout end restores bullets + printed type
- Draw-until-end overrides Stud-until-end

## Shipped

`_24221` + `Action_24221` + `State_shootout24221` (`4024221`). Transition `'24221'` on `SHOOTOUT_PLAYS`. Draw-until-end helpers on `ShootoutTrait`; last-applied vs Stud-until-end. JS panel pick + mode buttons. Suite 1310/0 (9 card + 3 framework type-event cases). States integrity green.

## Both hidden when only one effect is legal

User: if only 1 option is available in `shootout24221`, don't show "Both (1 Ghost Rock)".

The first ship listed `both` whenever stash ≥ 1 and *either* `-2` or `become a draw` would change the game. That produced a two-button bar on an already-Draw dude (`-2` + Both) and a two-button bar on a 0-bullet Stud (`Become a draw` + Both). Paying 1 GR in those cases is a worse duplicate of the free single mode, and "give both effects" cannot resolve when one effect is a no-op.

WHY gate this in `getLegalModesForDude` rather than only in JS: state args `modesByDudeId` drive the buttons, and `resolveConfirm` re-checks the same list. Hiding the button without rejecting `mode=both` would still let a crafted confirm spend GR for one effect.

JS `refreshShootout24221Buttons` already shows Both only when `modes.includes('both')`, so no client change.

Card suite 9/0. Full `php tests/run.php` after this. Both still listed for a Stud dude with bullets and stash ≥ 1.

## Leftovers

- `_24241` can reuse `markDudeDrawUntilShootoutEnd` later. Do not invent a second Draw list.
- No live Studio table this turn. Regression covers availability, modes, GR, Back, protection, Stud override, shootout-end restore.
- Skill fold landed in `2026-12-30-11`.
- Jacqueline Condition is cleared when Draw-until-end lands, because the board badge backup still paints Stud while that Condition is present. Easy to miss if someone later adds another "becomes a draw".
- Zombie picks the first legal mode of the first target (`bullets` before `draw` before `both`). Fine for timeout, not a strategy.
