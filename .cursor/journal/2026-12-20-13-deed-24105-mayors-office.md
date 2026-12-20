# Deed 24105 — The Mayor's Office

## What changed
- **`modules/php/cards/dt2/_24105.php`**: Implemented `IHasActions` + `ActionTrait`, added `TargetDudeId` mid-flow stash, and registered `Action_24105`. Constructor stats (`Cost = 4`, `Control = 2`, `Production = 2`, `Private`, `Government`) already matched `24105.jpg`.
- **`modules/php/cards/dt2/actions/Action_24105.php`**: `Controller Noon, Boot: Give +1 or -1 influence to a nearby dude.`
  - Nearby filter: `$dude->Location === $seat || $game->areLocationsAdjacent($seat, $dude->Location)` across all in-play dudes (any controller).
  - Two-step modal (`4024105` pick nearby dude → `5024105` choose `+1` or `-1` influence), deferring `EventCardBooted` and `setUsed` to mode resolve so Back from step 2 never boots the deed.
  - Uses `addTurnInfluenceToDude($target, $delta, $owner->Id)` (Nightfall cleanup via `EventHub::endTurnInfluenceForPlayer`) and notifies `dudeInfluenceChanged` with the target's controller `player_id`.
- **`modules/php/States.php` & `states.inc.php` & `modules/php/FrameworkActionsTrait.php`**: Added `HIGH_NOON_24105` (`4024105`) and `HIGH_NOON_24105_MODE` (`5024105`), hub transition `"24105"` on `HIGH_NOON` and `HIGH_NOON_ACTIN_CHOOSE_ACTION`, and Actin' dispatch.
- **`modules/php/States/dt2/State_highNoon24105.php` & `State_highNoon24105Mode.php`**: GameState classes matching `Game::CHOSEN_ACTION` first in `findAction()` for multi-copy deeds.
- **JS layers**: Wired `highNoon24105` / `highNoon24105Mode` in `OnEnteringState.dt2.js`, `OnUpdateActionButtons.dt2.js`, `OnLeavingState.dt2.js`, and `PlayerActions.js`.
- **Tests**: Added `tests/regression/dt2/_24105_Test.php` (5 tests).

## WHY
- Mirrored `_24116` (two-step modal) + `_24112` (`TurnInfluence`) so Back from step 2 re-picks the target inside Actin' without booting the deed or dumping the player out of Actin'.
- `areLocationsAdjacent` already encodes DT2e adjacency (street neighbors + Town Square ↔ all in-town deeds/homes; Out of Town ↔ nothing), so "nearby" is simply same seat or adjacent.
- `dudeInfluenceChanged` passes `$targetControllerId` (not `$playerId`) because modifying an opposing dude's influence changes *their* panel influence total.
- Updated `.cursor/skills/create-deed/` (`SKILL.md`, `pattern-b.md`, `references.md`) with `_24105` as the canonical nearby modal `±1` `TurnInfluence` exemplar (explicitly documenting `areLocationsAdjacent` + Town Square inclusion for in-town deeds).
