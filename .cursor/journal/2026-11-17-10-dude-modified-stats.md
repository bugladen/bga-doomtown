# Dude modified bullets / influence / upkeep

## WHY

In-play bonuses change a dude’s current stats without erasing printed values. Same pattern as Outfit `ModifiedProduction` / 7s5s Character modifiers.

## What landed

- `Dude`: `ModifiedBullets`, `ModifiedInfluence`, `ModifiedUpkeep`
- `resetCard()` restores them from printed `Bullets` / `Influence` / `Upkeep`
- Client props include `modifiedBullets` / `modifiedInfluence` / `modifiedUpkeep`
- Regression in `Card_Base_Test` covers construct + reset + props

## Not yet

- Effects that bump modified stats at runtime
- UI that prefers modified values over printed in counters/tooltips
