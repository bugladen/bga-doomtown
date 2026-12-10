# Collapsed highNoonInHandActionPay

## Verdict (confirmed + shipped)

**Removed** `HIGH_NOON_IN_HAND_ACTION_PAY` (241). User was right — 7s Wealth-pay leftover, not a DT need.

## WHY collapse

- DT Action cost is stash GR — same atomic deduct as Hire / Build / Buy (no dedicated pay seat).
- `HandAction::isAvailableToPlayer` already gates affordability.
- Mugging Cost 0 made 241 a pure Confirm click-through.
- No reaction window between leader and pay in DT.

## What moved where

| Old | New |
|---|---|
| `actPayForInHandAction` + state 241 | `payAndTriggerInHandAction()` private helper |
| Leader Confirm → `nextState('pay')` | Leader Confirm → pay+announce+`setUsed`+`EventActionTriggered` inline |
| No-leader hand Actin' → `pay` | Same helper from `actHighNoonActinChosen` |
| Pay UI Confirm / Back | Leader Confirm label shows `Pay N Ghost Rock` when cost > 0 |
| chooseLeader / actin transitions `pay` | `24216` + `endOfEvents` on those seats instead |

## Side fixes found while testing

1. **FakeGame `getObjectFromDB`** — `JobTrait::getPlayerStash` uses array-row SELECT; harness only stubbed that in `getUniqueValueFromDB`, so stash always read as 0. Cost>0 hand Actions were always "unaffordable" in tests. Added the array stub.

2. **`World::getCardById`** — checked `buildWorld()` before RAM. `addCardToWorld` then `setUsed` → `getCardById` rebuilt the world from DB (worldBuilt still false), wiped the Used=true instance, and persisted Used=false. Prefer isset(cards) before buildWorld. WHY keep this: any early-game `addCardToWorld` + `setUsed` before the first event drain hits the same trap.

## Do not bring back

A pay seat “for uniformity with cost > 0 Actions.” Cost > 0 still deducts inline; leader Confirm already labels the GR amount.
