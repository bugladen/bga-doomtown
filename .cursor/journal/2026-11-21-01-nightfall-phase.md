# Nightfall phase (DT2e §6)

## Why

Sundown end events previously jumped straight to `NEW_DAY`. Nightfall is the last phase of each day: optional hand discard, refill to max hand size, unboot, end until-EOT effects, refresh abilities — Dealer order.

## What

- State graph: `SUNDOWN_END_EVENTS` → Nightfall begin/events → per-player loop (discard → refill / discard-down → unboot → refresh) → Nightfall end → `NEW_DAY`
- `NightfallTrait`: st*/act*/arg* + hand-size / discard-allowance hooks
- Events: `EventNightfallBegin`, `EventNightfallEnd`, `EventNightfallHandRefilled`, `EventNightfallRefresh`
- Client: play-hand multi-select for optional discard and discard-down; `cardDiscardedFromHand` / `nightfallHandRefill` notifs
- Regression: `Nightfall_Test.php` + EventFactory + states integrity

## Notes

- Base max hand size 5 and discard allowance 1; card effects can override via `getMaximumHandSize` / `getNightfallDiscardAllowance` later
- Ability refresh / until-EOT cleanup is event-driven for card listeners; no per-ability use counters yet
