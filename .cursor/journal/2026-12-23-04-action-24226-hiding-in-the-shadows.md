# Action `_24226` — Hiding in the Shadows

Implemented **Hiding in the Shadows** (`_24226`, Action, 5♣, Cost 0):
`Noon: Target one of your dudes. Other players cannot target or affect that dude with Shootout abilities.`

## What changed & WHY

- **Non-Job hand Noon Action (`Action_24226` + `State_highNoon24226` `4024226`)**:
  - Mirrors `_24223` (Belligerence): `RequiresLeaderSelected = false`, skips `chooseLeader`, atomic discard on announce via `payAndTriggerInHandAction()`, transitions to `'24226'` (`HIGH_NOON_24226`), no `actBack()`, and `findAction()` reads `JOB_CARD_ID`/`JOB_ACTION_ID`.
  - Eligible targets: any in-play `Dude` controlled by the active player (`ControllerId === $playerId`).
- **Condition-based protection (`Game::HIDING_IN_THE_SHADOWS_CONDITION`)**:
  - WHY Condition instead of a separate global/DB column: Conditions are already persisted on `Card::$Conditions`, rendered on card hover, and synced to clients (`condition24226Started` / `condition24226Ended`).
  - DT2e rulebook: Noon abilities last until the end of the turn, so `EventHub` clears the condition on `EventNightfallRefresh` via `Action_24226::clearConditions24226ForPlayer($this->game, $playerId)` — independent of the discarded Action card.
- **Shootout ability gate (`ShootoutTrait::canOpposingShootoutAbilityAffectDude(Dude $dude, int $actingPlayerId): bool`)**:
  - WHY a dedicated helper instead of filtering `getOpposingPosseDudeIds()`: `getOpposingPosseDudeIds()` is also used for posse counting (Rattler `_24094`) and iterating opposing dudes' attached Goods (Faithful Hound `_24153`), neither of which targets or affects the opposing dude itself.
  - Wired into `Action_24181::getOpposingTargetIds()` (Soul Blast) and `Action_24145::getOpposingTargetDudeIds()` (La Quema). Future Shootout abilities that target or affect opposing dudes should check `canOpposingShootoutAbilityAffectDude()`.
- **JS**:
  - Reused `showHighNoon24223` / `clearHighNoon24223` / `refreshHighNoon24223Buttons` for `case 'highNoon24226':` in `OnEnteringState.dt2.js`, `OnLeavingState.dt2.js`, and `OnUpdateActionButtons.dt2.js`.
  - Added `HIDING_IN_THE_SHADOWS_CONDITION` to `modules/js/Game.js` and `notif_condition24226Started` / `notif_condition24226Ended` to `modules/js/Notifications.js`.
- **Minor fix**: Fixed `"Aces!` → `"Aces"` typo in `_24226::$Flavor` to match the printed card art.
- **Tests**: `tests/regression/dt2/_24226_Test.php` (4 tests, including a direct helper test) + `States_Integrity_Test.php` + full suite (886 passing, 0 failing; verified after the goods-ruling edit). The earlier "884" and "885" counts were not verified and are superseded.

## Gap check (follow-up, same session)

Question: will future cards respect Hiding in the Shadows without a reminder? Answer: not automatically. The helper is opt-in per card. So I added the note in three places future agents read:
- `.cursor/rules/opposing-keyword.mdc` (alwaysApply): new ruling 4 and do/don't table.
- `create-spell`, `create-dude`, `create-action`, `create-good` checklists: a "Shootout ability on opposing dude" item pointing at the helper.

Shootout abilities in the codebase that pick an opposing dude, and their status:
- Soul Blast `_24181` (Hex, Shootout): gated (target list and `act*` re-check).
- La Quema `_24145` (Shootout): gated (list and `act*` re-check via `getOpposingTargetDudeIds`).
- Faithful Hound `_24153` (Shootout, targets opposing **goods**): gated by host dude in `getOpposingTargetGoodsIds()`. Covers both the list and the act re-check (the act re-check reads that same list).
- Pinto `_24163`, Shane & Graves `_24118`, Rattler `_24094`: act on own posse or read posse size. Nothing to gate.
- Coachwhip `_24224` (Cheatin' Resolution): NOT gated. Ruling below.

### Rulings (user decided, 2026-12-23)
1. **Goods on a protected dude ARE protected.** Faithful Hound now skips goods whose host dude is protected. WHY: the user read "target or affect that dude" as covering that dude's attachments.
2. **Resolution / Cheatin' Resolution abilities are NOT blocked.** Only Shootout abilities are. WHY: the rulebook's timing section separates Shootout abilities ("during a shootout") from Resolution abilities ("during a Resolution phase"), and the card text says "Shootout abilities" only. Coachwhip can still ace a protected dude.
3. **Open (not ruled):** Spells attached to a protected dude. Not gated; the rule file says not to assume either way.

### Known gap (checked, not a bug in the list)
A Shootout ability whose target is picked before the protection lands could still resolve. Soul Blast's and La Quema's `act*` paths both re-check the list, so a Condition added after the target was picked is rejected.
