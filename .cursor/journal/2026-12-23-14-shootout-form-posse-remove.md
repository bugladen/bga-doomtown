# Shootout posse formation: allow removing existing posse members

## What changed
- **PHP**:
  - `modules/php/Game.php` & `tests/harness/FakeGame.php`: added `Game::SHOOTOUT_JOIN_BOOTED_IDS` (initialized to `'[]'`, cleared in `ShootoutTrait::clearShootoutState()`).
  - `modules/php/ShootoutTrait.php`:
    - `actJoinPosse()` records `$dude->Id` in `SHOOTOUT_JOIN_BOOTED_IDS` when `$joinInfo['needsBoot']` boots the dude.
    - Added `actLeavePosse(int $dude_id)` mirroring `JobTrait::actLeaveJobPosse()`: forbids removing the shootout leader (leader side) or mark (mark side), removes the dude from the active posse, refunds the join boot (`cardUnbooted`) if they booted specifically to join, notifies `posseLeft`, and transitions via `'join'` to refresh args.
  - `modules/php/ArgumentsTrait.php`: `argShootoutFormPosse()` now returns `removableDudeIds` (active side's posse minus the locked leader/mark).
  - `states.inc.php`: added `"actLeavePosse"` to `possibleactions` on `SHOOTOUT_FORM_LEADER_POSSE` and `SHOOTOUT_FORM_MARK_POSSE`.
- **JS / CSS**:
  - `modules/js/Setup.js`: `showShootoutFormPosse()` / `applyPosseRemoveHighlights()` make removable posse members selectable in the shootout panel (`#dt-shootout-overlay .dt-shootout-dude[data-card-id="…"]`), and `refreshShootoutFormPosseButtons()` shows the `Remove from Posse` button when `removableDudeIds` is non-empty.
  - `modules/js/PlayerActions.js`: added `onLeavePosse()`.
  - `modules/js/Notifications.js`: registered `posseLeft` and `notif_posseLeft()`.
  - `doomtown.css`: added `.dt-shootout-dude.dt-posse-removable` and `.dt-shootout-dude.dt-posse-selected` art outline styles.
- **Tests**:
  - `tests/regression/framework/CallOutDude_Test.php`: added coverage for `actLeavePosse` (removal, join-boot refund, `posseLeft`/`cardUnbooted` notifies, `removableDudeIds`) and rejecting leader/mark removal.

## WHY
- Mirrors `JobTrait::actLeaveJobPosse()` so players can undo a posse addition before clicking Done Forming Posse, without reverting moves or join-triggered effects, while refunding the join boot.
- Removable posse members are clicked in `#dt-shootout-overlay` rather than on board seats, following `shootout-panel-select.mdc` (board seats remain for joining dudes not yet in the posse).
