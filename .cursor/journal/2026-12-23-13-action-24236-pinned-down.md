# Action _24236 — Pinned Down (Hand Shootout Action)

## Card text
> **Shootout:** Target dude must be selected as the first casualty. If they are chosen as a shooter, they get -3 bullets.

## What changed
- `modules/php/cards/dt2/_24236.php`: implemented `IHasActions` + `ActionTrait`, registered `Action_24236`.
- `modules/php/cards/dt2/actions/Action_24236.php`: `HandAction` with `isShootoutAction() => true`, `getTargetDudeIds()` (any dude in either posse passing `canOpposingShootoutAbilityAffectDude`), `resolveConfirm()` (pays cost if > 0, notifies `actionCardPlayed`, marks Used, discards played hand action, calls `markDudePinnedDown()`, advances shootout plays).
- `modules/php/States/dt2/State_shootout24236.php` + `States::SHOOTOUT_24236 = 4024236` + `states.inc.php` transition `"24236" => States::SHOOTOUT_24236` on `SHOOTOUT_PLAYS`.
- `modules/php/FrameworkActionsTrait.php`: extended `getAvailableShootoutActionsForPlayer()` to scan hand `Action` cards for `HandAction` with `isShootoutAction()` (matching `getAvailableResolutionActionsForPlayer()`), and added `Action_24236` to `transitionToChosenShootoutAction()`.
- `modules/php/ShootoutTrait.php` + `modules/php/ArgumentsTrait.php` + `modules/php/Game.php` + `tests/harness/FakeGame.php`:
  - Added `Game::PINNED_DOWN_CONDITION` and `Game::SHOOTOUT_PINNED_DOWN_DUDES` (allows duplicate IDs so multiple copies stack `-3` bullets each).
  - `calculatePosseBulletBonuses()` subtracts `3 * getPinnedDownCountForDude($dude->Id)` when the pinned dude is chosen as shooter (clamped at 0; backup +1 unaffected).
  - `applyCasualtyChoice()`, `getCasualtyAllowedModes()`, and `argShootoutCasualties()` enforce that while any dude in the active posse is Pinned Down, only a Pinned Down dude can be chosen as casualty (no other dudes or Sidekicks). Because every casualty mode (`discard`, `ace`, `sendHome`) removes the dude from the posse, once chosen the remaining casualties are unrestricted.
  - `clearShootoutState()` calls `clearPinnedDownDudes()` to drop the global and `PINNED_DOWN_CONDITION` (DT2e: Shootout abilities last until end of shootout).
- JS (`Game.js`, `Notifications.js`, `OnEnteringState.dt2.js`, `OnLeavingState.dt2.js`, `OnUpdateActionButtons.dt2.js`, `PlayerActions.js`): wired `shootout24236` (panel-only dude select via `applyShootout24181Highlights`, white hand-card context highlight via `applyHandActionContextHighlight`) and `condition24236Started` / `condition24236Ended`.
- Regression: `tests/regression/dt2/_24236_Test.php`.

## WHY
- First hand-played **Shootout** Action card: extending `getAvailableShootoutActionsForPlayer()` to scan `getHandCardsWithActionsForPlayer()` mirrors `getAvailableResolutionActionsForPlayer()` cleanly without inventing a parallel hub.
- Allowing `actBack()` in `State_shootout24236` before committing/discarding matches the other `SHOOTOUT_PLAYS` target-selection states (`_24181`, `_24145`, `_24153`) while still discarding immediately on announce/confirm.
- Storing `SHOOTOUT_PINNED_DOWN_DUDES` as a list (with duplicates allowed) rather than a deduplicated set ensures two copies of Pinned Down on the same dude stack to -6 bullets if chosen as shooter, while `clearPinnedDownDudes()` deduplicates when clearing the hover Condition.

## Follow-up fix: actual -3 bullets on Dude::ModifiedBullets
- Originally `calculatePosseBulletBonuses()` only subtracted `3 * count` from a local `$bullets` variable without mutating the dude's `ModifiedBullets`. That meant the dude's bullet badge on the board and shootout panel stayed unchanged and any card effects reading `ModifiedBullets` didn't see the penalty.
- Added `Dude::$ShootoutBullets` (folded into `ModifiedBullets` in `LocationTrait::refreshDudeAttachmentBonuses()`, cleared in `Dude::resetCard()` and `clearPinnedDownDudes()`), `LocationTrait::addShootoutBulletsToDude()` / `clearShootoutBulletsOnDude()`, and `ShootoutTrait::applyPinnedDownShooterPenalty()`.
- `actChooseShooter()` (and `ZombieTrait` shooter pick) now calls `applyPinnedDownShooterPenalty($dude)` before `calculatePosseBulletBonuses()`, which updates `ModifiedBullets`, emits `dudeBulletsChanged` (triggering board + panel badge update and pulse), and lets `calculatePosseBulletBonuses()` read `ModifiedBullets` directly without double-subtracting. `clearPinnedDownDudes()` restores `ShootoutBullets` and emits `dudeBulletsChanged` at shootout end.

## Skill update (`create-action`)
- Updated `.cursor/skills/create-action/` (`SKILL.md`, `pattern-hand.md`, `wiring.md`, `references.md`, `checklist.md`) to document hand Shootout Actions with `_24236` as the canonical exemplar: `isShootoutAction()`, `getAvailableShootoutActionsForPlayer()` / `transitionToChosenShootoutAction()`, pre-commit `actBack()` + white hand highlight, panel-only selection + `canOpposingShootoutAbilityAffectDude()`, `Dude::$ShootoutBullets` for real `ModifiedBullets` + badge pulse, and stackable shootout globals cleared in `clearShootoutState()`.
