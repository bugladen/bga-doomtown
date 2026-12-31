> Part of **create-action**. Open from [SKILL.md](SKILL.md) when adding states, JobTrait hooks, JS, or tests.

## Framework pieces (already shipped with `_24216`)

| Piece | Path / id |
|---|---|
| `HandAction` | `modules/php/cards/actions/HandAction.php` |
| `JobTrait` | `modules/php/JobTrait.php` |
| Actin' scanner includes hand | `getAvailableNoonActionsForPlayer` |
| Choose leader | `HIGH_NOON_IN_HAND_ACTION_CHOOSE_LEADER` = 229 |
| Job form / oppose / resolve | `JOB_FORM_LEADER_POSSE` 242, `JOB_FORM_MARK_POSSE` 243, `JOB_CHECK_OPPOSITION` 244, `JOB_RESOLVE` 245 |
| Pay helper | `FrameworkActionsTrait::payAndTriggerInHandAction` |
| Events | `EventActionTriggered`, `EventTransition` |

### Job globals (mirror on `FakeGame`)

`JOB_ACTIVE`, `JOB_SUCCESS`, `JOB_CARD_ID`, `JOB_ACTION_ID`, `JOB_LEADER_ID`, `JOB_LEADER_PLAYER_ID`, `JOB_MARK_ID`, `JOB_MARK_LOCATION`, `JOB_MARK_PLAYER_ID`, `JOB_FORM_STEP`, `JOB_FORMING_SIDE`, `JOB_LEADER_POSSE`, `JOB_MARK_POSSE`.

## Adding a new Noon Job Action card

1. Card `_NNNNN extends Action` + `IHasActions` / `ActionTrait` + `new Action_NNNNN()`.
2. `Action_NNNNN extends HandAction` — `isJob()`, availability, `handleEvent` transition, mark/success resolvers.
3. GameState(s) under `States/dt2/` — unique ids (`.cursor/rules/unique-state-ids.mdc`). Mugging pattern: `402NNNN` mark, `502NNNN` mid-job UI, `602NNNN` post-success UI.
4. `states.inc.php` transitions: `"NNNNN"` from seats that drain `EventActionTriggered` (chooseLeader, actin choose, endOfEvents as needed) → mark state; mark → boot/job; success → ace / resolve.
5. `JobTrait::stJobResolve` (or equivalent dispatch) — `instanceof Action_NNNNN` → `resolveJobSuccess`.
6. JS: Actin' list already shows hand Actions; add `.dt2` enter/leave/buttons for mark / attachment multi-select; reuse job form / oppose chrome.
7. Regression `tests/regression/<expansion>/_NNNNN_Test.php` + `php tests/run.php tests/regression/framework/States_Integrity_Test.php`.

### State id habit (Mugging / Belligerence)

| State | Id |
|---|---|
| Mugging mark (`HIGH_NOON_24216`) | `4024216` |
| Mugging boot (`HIGH_NOON_24216_BOOT`) | `5024216` |
| Mugging ace (`HIGH_NOON_24216_ACE`) | `6024216` |
| Belligerence ability 1 (`HIGH_NOON_24223_1`) | `4024223` |
| Belligerence ability 2 (`HIGH_NOON_24223_2`) | `5024223` |
| Gamblin' Cheatin' Resolution check / window | `125` / `126` |
| Coachwhip! target select (`CHEATIN_RESOLUTION_24224`) | `4024224` |
| This'll Hurt in the Mornin' draw-hand pick (`CHEATIN_RESOLUTION_24240`) | `4024240` |
| This'll Hurt in the Mornin' pay or ace (`CHEATIN_RESOLUTION_24240_PAY`) | `5024240` |
| Hiding in the Shadows target select (`HIGH_NOON_24226`) | `4024226` |
| Kidnappin' mark (`HIGH_NOON_24235`) | `4024235` |
| Pinned Down target select (`SHOOTOUT_24236`) | `4024236` |
| Pistol Whip dual target select (`SHOOTOUT_24228`) | `4024228` |
| Faster on the Draw dual target select (`SHOOTOUT_24231`) | `4024231` |
| Sun in Yer Eyes dude + mode (`SHOOTOUT_24221`) | `4024221` |
| The Stakes Just Rose join + Stud (`SHOOTOUT_24220`) | `4024220` |
| Bounty Hunter target select (`HIGH_NOON_24238`) | `4024238` |
| Point Blank stud pick (`SHOOTOUT_RESOLUTION_24257`) | `4024257` |
| Point Blank opponent ace (`SHOOTOUT_RESOLUTION_24257_ACE`) | `5024257` |

Pick free ids — grep `States.php` for the literal (unique-state-ids rule). For no-leader hand Actions, add transition keys (`'NNNNN'` / `'NNNNN_1'`) on both `HIGH_NOON` (210) and `HIGH_NOON_ACTIN_CHOOSE_ACTION` (225) in `states.inc.php`. A Noon callout GameState also needs `'callOutAccept' => States::SHOOTOUT_BEGIN` (and `'callOutRespond'` when the mark may refuse). For hand Shootout Actions, add `'NNNNN' => States::SHOOTOUT_NNNNN` on `SHOOTOUT_PLAYS` (253), wire `transitionToChosenShootoutAction()` in `FrameworkActionsTrait`, and mirror any new shootout globals/conditions on `FakeGame`. For hand Cheatin' Resolutions, add `'NNNNN'` on both `SHOOTOUT_RESOLUTION` (259) and `GAMBLIN_CHEATIN_RESOLUTION` (126) and mirror `GAMBLIN_CHEATIN_PLAYERS`, `GAMBLIN_CHEATIN_RESOLUTION_PASS_COUNT`, `CHEATIN_RESOLUTION_CONTEXT` on `FakeGame`. Wire `transitionToChosenResolutionAction()` to `beginResolution()`. A Cheatin' follow-up GameState (`502NNNN`) needs `'next'`, `'end'`, and `'next_gamblin'` too, plus a `'stay'` self-loop when it repeats per card. For a hand **Resolution** that is not Cheatin', add `'NNNNN'` on `SHOOTOUT_RESOLUTION` only, wire `transitionToChosenResolutionAction()` to `nextState('NNNNN')`, and mirror any card-local context global on `FakeGame`. If the opponent must choose afterward, add the follow-up GameState (`502NNNN`) with `'next' => SHOOTOUT_RESOLUTION_CHECK` and `'end' => SHOOTOUT_END`.

## Client UX checklist (lessons from 24216 group)

| UI | Habit |
|---|---|
| Actin' hand row | Cost badge from `fromHand` / `cost` |
| Leader Confirm | `Pay N Ghost Rock` when cost > 0 |
| Job form Join Posse | Always visible; `disabled` until selection |
| Job form Done | Label **Next** on steps 1–3; **Done** on 4; no `(n/4)` in status |
| Empty form windows | Auto-skip via `settleJobLeaderFormStep` |
| Job shootout panel | Title **Job Shootout**; subtitle Tippy on `jobCard` |
| Shootout location | `describePublicPlayLocation` / `formatShootoutLocationLabel` |
| Opponent draw-hand picker (`_24240`) | `mount24240Panel` / `unmount24240Panel`; any new child of `#starting-hand-wrapper` needs `pointer-events: auto` |

## Regression layout

| Path | Role |
|---|---|
| `tests/regression/dt2/_24216_Test.php` | Exemplar: Actin' list, leader, unopposed success, boot/ace, fail discard, job shootout client args |
| `tests/regression/framework/States_Integrity_Test.php` | New state ids / transitions |
| `tests/harness/FakeGame.php` | Job globals + stash row for `getObjectFromDB` |

Harness tips:

- Put Action in `Hand-{playerId}`; seed unbooted leader + opposing mark.
- Stash must be readable via array-row `getObjectFromDB` (not only `getUniqueValueFromDB`) or Cost>0 always fails.
- Assert discard location **on pay+announce** (card is not still in hand during later picks). Assert `actionUsed` `[true, false]` after announce — discard clears Used.
- Callout cards: after the target pick, assert `CALL_OUT_LEADER_ID` / `CALL_OUT_MARK_ID`, the skip-or-respond transition, then `stShootoutBegin` posse seed. Gunslinger Noon spawn: token at the mark location, removed after `stShootoutEnd`.
- Read actions via `$card->getActions()[0]` (`$Actions` is protected), pass only `string $actionId` to `actHighNoonActinChosen($actionId)`, and mirror any new `Game::*_CONDITION` constant on `FakeGame`.
- Seed `'Town Square'` (with a space, matching `getAllPlayLocations()`), not `'TownSquare'`, whenever a test exercises `getAllInPlayDudes()` / `clearAllShootoutBullets()`.
- Hand **Shootout** Actions: put the card in `Hand-{playerId}`; seed `SHOOTOUT_LOCATION` plus leader/mark player ids and posse JSON lists. They are **not** listed by Actin' (`getAvailableNoonActionsForPlayer`). Assert `getAvailableShootoutActionsForPlayer`. Dual-pick states confirm with `own_dude_id` + `target_dude_id`. If the card does not boot "your dude", assert a **booted** own-posse dude stays legal (`_24231`). Keyword-gated Stud: assert printed Deputy Draw becomes Stud, and a Draw dude with granted Deputy also becomes Stud. Modal Shootout (`_24221`): confirm with `dude_id` + `mode`; assert Both hidden when stash is 0 or when only one effect is legal; assert Draw-until-end restores at shootout end and last-applied beats Stud-until-end. Mirror `SHOOTOUT_DRAW_UNTIL_END` on `FakeGame`. Join-from-outside (`_24220`): seed an own dude **not** in the posse; assert booted / adjacent / far own dudes stay legal; confirm joins via `joinDudeToPosseByAbility` without booting; Draw dude becomes Stud-until-end and restores at shootout end; Ramiro join opens `JOIN_POSSE_24093`.
- Hand **Resolution** Actions (not Cheatin'): same posse seed, plus `SHOOTOUT_ACTIVE = 1` if the test aces a dude (empty-posse end is real). Assert `getAvailableResolutionActionsForPlayer`, and assert the card is absent from Actin', Shootout Plays, and Gamblin' Cheatin' Resolution. Back before confirm must leave the card in hand. Confirm discards and asserts `actionUsed` `[true, false]`. If Boot is a cost, a booted stud is illegal. If the follow-up is an opponent ace, switch `activePlayerId` / `currentPlayerId` to the opponent before calling the ace action; after restore + `advanceShootoutResolutionAfterPlay()`, a 2-player table's active player is the opponent, not the caster. Hiding in the Shadows must **not** drop a Resolution ace target.
- Hand **Cheatin' Resolution** that changes a draw hand (`_24240`): seed five real cards per `GamblingHand-{id}` with duplicate rank + suit for a cheatin' hand, and set `GAMBLIN_CHEATIN_PLAYERS` to match. The snapshot alone does not satisfy a live `evaluateGamblingHand()` gate. Seed deck cards for replacements, or the draw reshuffles the discard pile. In shootout tests, fill both posses even if no dude is involved; empty posses send the advance to `'end'`. After the advance, the opponent is active on a 2-player table even when they made no choice, so assert the skipped follow-up through the transition. Cover a card whose owner is not the holder, the `discards` payload, and an empty deck (one deck card plus two discards proves every discard happened before the reshuffle). For pay-or-ace, assert both stashes, mixed choices, the `'stay'` loop, and rejection at 0 stash.

Run:

```
php tests/run.php tests/regression/dt2/_NNNNN_Test.php
php tests/run.php tests/regression/framework/States_Integrity_Test.php
php tests/run.php
```

## i18n / log

- Announce / mark / boot / success: `clienttranslate` + `getInjectCode()` for dudes/cards.
- Do not put `*_inject_code` in `'i18n' => […]`.
- Job success reason phrases passed into `sendDudeHomeBooted` are player-facing — wrap them.
- Exception messages: `clienttranslate`.
- Choices that pay or ace: explain the choice on the existing line with the optional `$message` / `$extraArgs` of `removeGhostRockFromPlayerStash()` and `aceCardFromPlay()`. See `Action_24240::choiceLogArgs()`.
