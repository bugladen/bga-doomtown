# Deed _24124 — Sherman Mortgage

## What was implemented
Implemented **Sherman Mortgage** (`_24124`: 7♦, Cost 2, Control 1, Production 1, Public):
> When a shootout starts, boot this deed.
> While unbooted, increase the cost of each other player's deeds by 1 for every four deeds that player owns (round down).

- Added `EventShootoutStarted` (`modules/php/world/events/EventShootoutStarted.php`), registered on `Events::ShootoutStarted` and `EventFactory::createShootoutStartedEvent()`, and fired it in both `ShootoutTrait::stShootoutBegin()` (call-outs) and `JobTrait::beginJobShootout()` (opposed Jobs).
- Added `Deed::isInPlay()`, `Deed::getOtherPlayerDeedCostIncrease(Game, int)`, and `Deed::getEffectiveCost(Game, int)` so any in-play deed can modify other players' deed costs.
- Updated `FrameworkActionsTrait` (`canBuildDeed`, `actBuildDeed`, `canInventGadget`, `actInventGadget`, `finalizeInventedDeedPlacement`) to use `getEffectiveCost()` instead of raw `$Cost`.
- Added `Game::notifyHandCostsChangedForPlayer()` and `Game::notifyAllPlayersHandCostsChanged()` (mirrored on `FakeGame`) and called them on deed build (`placeBuiltDeed`), deed boot/unboot (`EventHub`), deed discard (`EventHub`), and deed control flip (`LocationTrait::applyDeedControlCheck`).
- Regression suite: `tests/regression/dt2/_24124_Test.php`.

## WHY decisions
1. **`EventShootoutStarted` instead of ad-hoc boot in `stShootoutBegin`**: per `world-events.mdc`, any card-reactable game-state edge should be a typed World event so future "when a shootout starts" cards share one hub path across both call-outs and opposed Jobs.
2. **Persist `$card` before `notifyAllPlayersHandCostsChanged()` in `EventHub::handleCardBooted` / `handleCardUnbooted`**: `World::runEvents` persists dirty cards after `handleEvent`, so calling `getAllInPlayDeeds()` inside `EventHub` before `updateCardObjectInDb($card)` would read stale `Booted` state from DB and fail to clear/apply the hand cost overlay.
3. **Count by `OwnerId`, not `ControllerId`**: printed text says "for every four deeds that player owns (round down)", whereas "each other player" compares against Sherman Mortgage's `ControllerId`.
4. **Zero JS changes needed**: `applyHandCostOverlay` and `notif_handCostsChanged` already render and pulse `.dt-hand-cost-overlay` whenever `effectiveCost !== card.cost` (both increases and decreases).

## Multiple Shermans (multiplayer)
- Stacking is by design: `Deed::getEffectiveCost` sums `getOtherPlayerDeedCostIncrease` over every in-play deed, so each Sherman adds its own +1 per 4 owned deeds.
- Each Sherman skips only its own controller (`$controllerId === $playerId` → 0), so in 3+ player games each one taxes everyone else.
- Rulebook (misc/Assets/rulebook.txt, "UNIQUE & NON-UNIQUE"): deeds are Unique by default, meaning each **player** may have one copy in play. Two Shermans can only come from two different owners. The earlier "two copies stack" test put both under player 1, which is an illegal state; replaced with a 3-player test (Alice + Bob Shermans, Carol taxed +2, Alice taxed +1 by Bob only, both boot on shootout start).
- **Fixed per-owner Unique check:** updated `FrameworkActionsTrait::isUniqueTitleAlreadyInPlay(string $title, int $excludeCardId = 0, int $ownerId = 0)` to scope by `OwnerId` (with `ControllerId` fallback if `OwnerId === 0`) and also check `$ownerId`'s Boot Hill (`getPlayerBootHillName($ownerId)`). Updated all call sites in `FrameworkActionsTrait.php` and `Action_24117.php` to pass `$playerId`, and added regression coverage in `_24124_Test.php`.

## Follow-up: complete in-hand cost overlay & tooltip parity
- Updated the three hand-draw serialization sites that previously called `getPropertyArray` instead of `getHandPropertyArray($this, $playerId)`:
  - `NightfallTrait::stNightfallRefill()` (`drawCard`)
  - `DebugTrait::debug_AddCardToHand()` (`drawCard`)
  - `StatesTrait::stAfterStartingDudes()` (`playHand`)
- Also added `notifyAllPlayersHandCostsChanged()` in `FrameworkActionsTrait::actChooseCoreDeedSide()`.
- Added a `Current Cost` row to `Utilities.js` (`createTextTooltipForDeed` and `createTextTooltipForDude`) whenever `effectiveCost !== cost`, and refreshed the hand card Tippy tooltip inside `notif_handCostsChanged` alongside the badge pulse.
- Expanded `_24124_Test.php` to verify live `handCostsChanged` sync on 4th-deed build, discard back to 3, Nightfall unboot, deed control flip, and Nightfall `drawCard` refill.
