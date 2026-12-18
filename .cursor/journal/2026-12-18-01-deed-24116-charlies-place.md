# Charlie's Place (`_24116`) — Controller Noon Boot +2 or -2 bullets (`TurnBullets`)

## Context
Printed text on `24116.jpg`: **Controller Noon, Boot:** Give a dude at this location +2 or -2 bullets.
Keywords: **Public • Saloon**.
Stats verified against JPG: **Diams 5, Cost 3 / Control 1 / Production 2** (stub already matched).

## Decisions (WHY)

### 1. `TurnBullets` mirroring `TurnInfluence`
Per the Cardinal Duration Rule (DT2e §4.7), Noon abilities without a printed duration last **until end of turn (Nightfall)**.
- Added `Dude::$TurnBullets`, `clearTurnBullets()`, and `'turnBullets'` property; reset to 0 in `resetCard()`.
- Folded into `LocationTrait::refreshDudeAttachmentBonuses()` (`$dude->Bullets + $dude->TurnBullets` before goods and continuous ability bonuses) so mid-turn attachment/CP refreshes never drop the modifier.
- Added `addTurnBulletsToDude`, `clearTurnBulletsOnDude`, `notifyDudeTurnBulletsEnded`, and `endTurnBulletsForPlayer` in `LocationTrait`, and wired the Nightfall sweep in `EventHub::EventNightfallRefresh` so expiry never depends on Charlie's Place remaining in play.
- `addTurnBulletsToDude` / `clearTurnBulletsOnDude` call `applyDeedControlCheck($deedId)` when at a deed seat so Rowdy deeds / bullets-for-control dudes update immediately.
- `ModifiedBullets` stores the algebraic sum (can go negative on a 1-bullet dude getting -2); `Dude::getGrit()` and `ShootoutTrait` already clamp with `max(0, $dude->ModifiedBullets)`.

### 2. Two-step modal Actin' flow (mirroring B & B Attorneys `_24113`)
- Step 1 (`HIGH_NOON_24116 = 4024116`, `State_highNoon24116`): pick any in-play dude at `Deed-{$owner->Id}` (any controller — text says "a dude at this location"). Stashes `TargetDudeId` without booting.
- Step 2 (`HIGH_NOON_24116_MODE = 5024116`, `State_highNoon24116Mode`): `+2 bullets` (`actPlusBullets24116`), `-2 bullets` (`actMinusBullets24116`), or `Back` (`clearTargetDude` + `nextState('back')`, never booting).
- Boot cost goes through `EventCardBooted` only; `setUsed($game, true)` after `addCardToWorld`; `dudeBulletsChanged` notification repaints the Dude's bullets badge via `updateDudeInPlayStats`.

## Shipped
- `EventCardBulletsChanged` (`Events::CardBulletsChanged`, `EventFactory::createCardBulletsChangedEvent`, queued in `LocationTrait::refreshDudeAttachmentBonuses` on any `ModifiedBullets` delta; `clearTurnBulletsOnDude` zeros `TurnBullets` without pre-mutating `ModifiedBullets` so Nightfall expiry also emits the event)
- `Dude.php`, `LocationTrait.php`, `EventHub.php`, `Notifications.js` (`TurnBullets` + `dudeBulletsChanged`)
- `_24116.php`, `Action_24116.php`, `State_highNoon24116.php`, `State_highNoon24116Mode.php`
- `States.php`, `states.inc.php`, `FrameworkActionsTrait.php`
- `OnEnteringState.dt2.js`, `OnUpdateActionButtons.dt2.js`, `OnLeavingState.dt2.js`, `PlayerActions.js`
- `tests/regression/dt2/_24116_Test.php` (6/6 passing; `States_Integrity_Test` 3/3 passing; `EventFactory_Test` passing)
- Hover Condition stamps (`Game::CHARLIES_PLACE_PLUS_BULLETS_CONDITION` / `CHARLIES_PLACE_MINUS_BULLETS_CONDITION`, mirrored on `FakeGame`, cleared at Nightfall, Tippy refreshed in `notif_dudeBulletsChanged`)
- Updated `.cursor/skills/create-deed/` (`SKILL.md`, `pattern-b.md`, `wiring.md`, `references.md`, `checklist.md`) with `TurnBullets`, `EventCardBulletsChanged`, pre-clear delta trap, hover Conditions, World spy `buildWorld()` ordering, and `_24116` exemplar.

## Follow-up: `condition24116Started` / `condition24116Ended`
- Added `Action_24116::placeCondition24116` and `Action_24116::clearConditions24116` (persisting via `updateCardObjectInDb` + `addCardToWorld` and emitting `condition24116Started` / `condition24116Ended`), matching `Action_24012` / `Action_24079` / `_24103`.
- WHY: Previously `Action_24116` only called `$target->addCondition($condition)` and relied on `dudeBulletsChanged` + `World::runEvents(true)` to flush `IsUpdated` to DB and sync hover. Explicitly persisting + emitting dedicated condition notifs ensures hover updates immediately even if no event is queued, and keeps all Condition stamps on one uniform client pattern (`Game.js` constants + `Notifications.js` handlers).

## Follow-up: Bullet badge pulse on grant & Nightfall expiry
- Updated `notif_dudeBulletsChanged` in `modules/js/Notifications.js` to call `pulseDudeBulletBadges(dudeId)`, which runs `pulseShootoutPanelBulletBadge` (`dt-shootout-bullet-type-pop`, `0.55s` scale pop) on `#card-${dudeId} > .dt-card-bullets` (and any shootout-panel copy if present).
- Bumped `dudeBulletsChanged` synchronous notif duration from `500ms` to `650ms` (matching `shootoutPanelBulletTypes`) so the `0.55s` pulse completes before subsequent Nightfall or High Noon notifications run.
- WHY: Both Charlie's Place grant (`Action_24116::resolveMode`) and Nightfall removal (`LocationTrait::notifyDudeTurnBulletsEnded`) flow through `dudeBulletsChanged`, so pulsing in `notif_dudeBulletsChanged` covers both paths with zero PHP changes and reuses the exact badge pop already used for Jacqueline (`_24103`) and Dave (`_24086`).
