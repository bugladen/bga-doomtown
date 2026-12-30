# Point Blank `_24257`

User: `/create-action 24257`. Last notes today: 24093 Ramiro + empty-posse end (`2026-12-30-05`–`07`). Unrelated.

## Card

JPG: Clubs K (13), Cost 0, Neutral, qty 2. Stub already matches. Text: *Resolution: Boot your non-token stud dude in this posse. Your opponent must ace a dude in their posse with lower bullets than your dude's bullets.*

This is a **hand Resolution**, not Cheatin' Resolution. Gamblin' scanner only lists `isCheatinResolutionAction`, so leaving that flag false is enough — do not copy Coachwhip's Gamblin' hop.

## Shape I am shipping

Two GameStates:

1. `4024257` caster picks the stud. Card stays in hand; `actBack` allowed; white hand highlight. Same as other Resolution confirm seats (`24085` / `24162`) and hand Shootout pre-commit (`_24236`).
2. On confirm: pay/discard/`setUsed`, boot the stud, switch active player to the shootout opponent, `5024257` opponent must ace.

WHY not Coachwhip discard-on-click: Coachwhip marks Cheatin' Resolution used against a player on announce and may hand the choice to the opponent immediately. Point Blank is a normal Resolution; the caster still chooses the boot target, and Back should return to the Resolution hub without discarding.

WHY two states: "your opponent must ace" is a real opponent choice after the boot cost is paid. Combining both picks on the caster would ignore the printed "must".

## Legality

- Boot is a cost → unbooted only.
- Stud via `getEffectiveBulletType` (Dave all-Draw, Stud-until-end, attachments).
- Non-token: Gunslinger `_24261` is a Stud token and would otherwise be a legal boot.
- "In this posse": `isDudeInPlayerPosse` + ControllerId.
- Opponent ace list: opposing posse, `ModifiedBullets` strictly lower than the chosen stud. Equal bullets are illegal.
- Availability: at least one bootable stud that has at least one legal ace. Rulebook: if no part of the ability changes the game, it cannot be used. Booting with no legal ace would leave the "must ace" clause unresolvable.
- Hiding in the Shadows does **not** apply — Resolution, not Shootout (ruling 2026-12-23). Test that a protected opposing dude stays aceable.
- Empty posse after the ace: `advanceShootoutResolutionAfterPlay` already ends the fight. Ace state needs `'end'`.

## Shipped

`_24257` + `Action_24257` + `State_shootoutResolution24257` (`4024257`) + `State_shootoutResolution24257Ace` (`5024257`). Resolution hub transition `'24257'`. `POINT_BLANK_CONTEXT` on Game/FakeGame, cleared on shootout end. Panel-only picks. Opponent chooser, then restore caster and `advanceShootoutResolutionAfterPlay`.

Suite 1297/0 (8 new). States integrity green. No live Studio table this turn.

## Test trap

After the ace, I first asserted active player 101. Wrong. Restore caster, then `advanceShootoutResolutionAfterPlay` calls `activeNextPlayer`, so a 2-player table lands on 102. The restore still matters: skipping it would advance from the opponent and give the caster another Resolution in a row.

## Leftovers

- Skill fold landed in `2026-12-30-09`.
- Checklist pay/World/EventTransition items are Noon-shaped; this card uses Resolution confirm discard like `_24236`, not `payAndTriggerInHandAction`.
- Opponent with one legal ace still has to click. Same as Coachwhip. Fine.
- Bounty: originally passed `$opponentId` into `aceDudeFromPlayByEffect`. That skipped Wanted bounty because the chooser is the aced dude's controller. User said Fix; now passes `$ctx['casterId']`. Regression seeds 3 bounty and asserts the caster stash.
