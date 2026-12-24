# Action _24228 — Pistol Whip (Hand Shootout Action)

## Card text
> **Shootout:** Boot your dude in this posse to send a dude in the other posse home booted. Your dude gets -1 bullets *(minimum 0)*.

## What changed
- `modules/php/cards/dt2/_24228.php`: implemented `IHasActions` + `ActionTrait`, registered `Action_24228`.
- `modules/php/cards/dt2/actions/Action_24228.php`: `HandAction` with `isShootoutAction() => true`:
  - `getOwnEligibleDudeIds()`: unbooted dudes controlled by `$playerId` in `$playerId`'s posse.
  - `getOpposingTargetDudeIds()`: opposing posse dudes passing `canOpposingShootoutAbilityAffectDude()`.
  - `resolveConfirm($game, $ownDudeId, $targetDudeId)`: pays cost if > 0, notifies `actionCardPlayed`, marks Used, discards played hand action, boots own dude via `EventFactory::createCardBootedEvent` + `runEvents(true)`, reloads own dude and applies `addShootoutBulletsToDude($freshOwnDude, -1, $owner->Id)` + `dudeBulletsChanged` notify, sends opposing dude home booted via `sendOpposingDudeHomeBootedByAbility()`, transitions to `'end'` if a posse emptied or calls `advanceShootoutPlaysAfterPlay()`.
- `modules/php/States/dt2/State_shootout24228.php` + `States::SHOOTOUT_24228 = 4024228` + `states.inc.php` transition `"24228" => States::SHOOTOUT_24228` on `SHOOTOUT_PLAYS` + `FrameworkActionsTrait::transitionToChosenShootoutAction()`.
- `modules/php/ShootoutTrait.php`: added `clearAllShootoutBullets()` and called it in `clearShootoutState()` so shootout-duration bullet modifiers from any card (not just Pinned Down `_24236`) clear and notify `dudeBulletsChanged` at shootout end.
- JS (`OnEnteringState.dt2.js`, `OnLeavingState.dt2.js`, `OnUpdateActionButtons.dt2.js`, `PlayerActions.js`): wired `shootout24228` with dual panel-only selection (one unbooted own posse dude + one opposing posse dude) and white hand-card context highlight, enabling `Confirm` once both are selected.
- Regression: `tests/regression/dt2/_24228_Test.php`.

## WHY
- Single `State_shootout24228` state with dual panel selection (`own_dude_id`, `target_dude_id`) avoids a second server round-trip while keeping `Back` available before commit/discard.
- `clearAllShootoutBullets()` sweeps `getAllInPlayDudes()` after `clearPinnedDownDudes()` so any dude with `ShootoutBullets !== 0` (even if they fled home during the shootout) has their `ModifiedBullets` restored and badge updated at shootout end without needing a separate global per card.
- Reloading `$ownDude` from DB after `EventCardBooted` + `runEvents(true)` ensures `addShootoutBulletsToDude()` does not overwrite `Booted = true` with a stale object.
