# Clanton Ranch (`_24114`) — Controller Noon Boot: +1 GR when not Dealer

## Context
Printed text on `24114.jpg`: **Controller Noon, Boot:** If you are not the Dealer, gain 1 ghost rock.
Keywords: **Private • Ranch • Out of Town**.
Stats verified against JPG: **Diams 4, Cost 2 / Control 0 / Production 1** (stub already matched).

## Decisions (WHY)

### 1. Gate availability on `!isDealer`
- `Action_24114::isAvailableToPlayer()` checks `$game->globals->get(Game::DEALER, 0) !== $playerId` in addition to `ControllerId` and `!$owner->Booted`.
- WHY: If the controller IS the Dealer, the ability cannot produce any effect; hiding it from Actin' avoids a dead-end boot and matches DT2e ability legality. `resolveNoonBoot()` also re-checks `isAvailableToPlayer()` so direct calls while Dealer are rejected.

### 2. Confirm-only single-step GameState (`HIGH_NOON_24114 = 4024114`)
- No target selection needed — mirrors `State_highNoon24081` / `State_highNoon24078` (`Confirm` + `Back`).
- `findAction()` checks `Game::CHOSEN_ACTION` first before falling back to the first `Action_24114`, so two copies of Clanton Ranch (`Quantity = 2`) in play resolve the exact copy chosen in Actin'.

### 3. Reloaded-card `setUsed` trap
- After `EventCardBooted` + `runEvents(true)`, reloading `$owner = $game->getCardObjectFromDb($owner->Id)` produces a fresh `Action_24114` instance. Calling `$this->setUsed($game, true)` mutated the old `$this` while World/DB held the fresh `$owner` with `Used = false`.
- Fixed by looking up the matching `$candidate->Id === $this->Id` on the reloaded `$owner` and calling `$usedAction->setUsed($game, true)`. Regression test caught this immediately.

## Shipped
- `modules/php/cards/dt2/_24114.php`, `modules/php/cards/dt2/actions/Action_24114.php`
- `modules/php/States/dt2/State_highNoon24114.php`
- `modules/php/States.php`, `states.inc.php`, `modules/php/FrameworkActionsTrait.php`
- `modules/js/OnEnteringState.dt2.js`, `modules/js/OnUpdateActionButtons.dt2.js`, `modules/js/OnLeavingState.dt2.js`, `modules/js/PlayerActions.js`
- `tests/regression/dt2/_24114_Test.php` (5/5 passing; `States_Integrity_Test` 3/3 passing)

## Follow-up: Ghost Rock flight from Clanton Ranch to Stash
- Added `Utilities.animateGhostRockFromCard(playerId, amount, cardId)` (flies from `#card-{cardId}` to `#ghostrock-{playerId}` using `animateGhostRockFlight`).
- Extended `Notifications.notif_stash` to handle `args.card_id` (in addition to `args.outfit_id`), and passed `'card_id' => $owner->Id` from `Action_24114::resolveNoonBoot`.
- Asserted `card_id` on the `stash` notify in `_24114_Test`.
- Updated `.cursor/skills/create-deed/` (`SKILL.md`, `pattern-b.md`, `wiring.md`, `references.md`, `checklist.md`) with `_24114` as the canonical confirm-only Controller Noon Boot deed, reloaded-card `setUsed` trap, `Game::CHOSEN_ACTION` multi-copy lookup, Dealer gate, and `stash` `card_id` GR flight.
