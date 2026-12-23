# Action `_24223` — Belligerence

Implemented **Belligerence** (`_24223`, Action, 4♣, Cost 0) with two non-Job Noon hand abilities:
1. `Noon: Give a wanted dude +1 bullets and +1 influence until Noon next turn.`
2. `Noon, Pay 1 Ghost Rock: Give a dude 1 bounty to unboot them.`

## What changed & WHY

- **`HandAction::getTotalGhostRockCost(Game $game): int`** (`modules/php/cards/actions/HandAction.php` + `FrameworkActionsTrait::payAndTriggerInHandAction`):
  - WHY: Belligerence has printed `Cost = 0`, but Ability 2 has an ability-level `Pay 1 Ghost Rock` cost. Routing availability, Actin' `cost` prop, and `payAndTriggerInHandAction` stash deduction through `getTotalGhostRockCost()` lets any multi-ability or extra-GR-cost HandAction work cleanly without a separate pay state.
- **"Until Noon next turn" stat bonuses** (`Dude::$NextNoonBullets`, `Dude::$NextNoonInfluence`, `LocationTrait::addNextNoonBulletsToDude()`, `addNextNoonInfluenceToDude()`, `endNextNoonBonusesForAllPlayers()`, `EventHub` handling `EventHighNoonBegin`):
  - WHY separate fields from `TurnBullets`/`TurnInfluence`: `Turn*` clears at Nightfall (`EventNightfallRefresh`). Belligerence's bonus explicitly lasts *until Noon next turn*, so it must survive Nightfall and sweep-clear on `EventHighNoonBegin` (same pattern as Ike `_24079` clearing on `EventProductionPhaseEnd`).
- **Two HandActions + two GameStates** (`Action_24223_1`, `Action_24223_2`, `State_highNoon24223_1` `4024223`, `State_highNoon24223_2` `5024223`):
  - Both set `RequiresLeaderSelected = false`, so Actin' calls `payAndTriggerInHandAction()` directly (atomic GR deduct + discard on announce + `EventActionTriggered` → `EventTransition` to `'24223_1'` / `'24223_2'`).
  - No `actBack()` in either state since the hand Action is already paid and discarded before entering target selection.
  - Ability 1 targets any wanted Dude (`Bounty > 0`); Ability 2 targets any booted Dude (`Booted === true`), adds 1 bounty via `addBountyToDude()`, and queues `EventCardUnbooted`.
- **JS**: Wired `highNoon24223_1` and `highNoon24223_2` in `OnEnteringState.dt2.js`, `OnLeavingState.dt2.js`, and `OnUpdateActionButtons.dt2.js` using the shared `applyActinDudeHighlights` / `actSelectActinDude` flow (Confirm button only, no Back).
- **Tests**: `tests/regression/dt2/_24223_Test.php` (4 tests) + `States_Integrity_Test.php` + full `php tests/run.php`.

## Follow-up: `create-action` skill update
- Updated `SKILL.md`, `pattern-hand.md`, `wiring.md`, `references.md`, and `checklist.md` under `.cursor/skills/create-action/` with `_24223` (Belligerence) as the canonical non-Job / multi-ability hand Action exemplar: `HandAction::getTotalGhostRockCost()`, post-pay target GameStates (no `actBack()`, `findAction()` via `JOB_CARD_ID`/`JOB_ACTION_ID`), `NextNoonBullets`/`NextNoonInfluence` clearing on `EventHighNoonBegin`, `$dude->Bounty > 0` wanted check, and fixing the stale discard-timing bullet in `SKILL.md`.
