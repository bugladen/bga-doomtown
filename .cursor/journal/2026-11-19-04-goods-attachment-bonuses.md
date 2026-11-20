# Goods attachment Modified* bonuses

## Why

Attached goods print bullet / influence / control bonuses that apply to the Dude while the goods are attached. Buy and Trade were placing goods without updating `ModifiedBullets` / `ModifiedInfluence` / `ModifiedControl`, so board badges and panel totals stayed wrong.

## What

- `refreshDudeAttachmentBonuses(Dude)` rebuilds Modified* from printed + currently attached goods
- Called on attach (`attachGoodsToDude`) and on trade (`moveAttachedGoodsToDude` refreshes both Dudes)
- `attachGoods` / `tradeGoods` notifies include updated Dude props + player influence/control
- Client `updateDudeInPlayStats` / `refreshDudeStatBadges` repaints Dude badges and panel totals
- Regression: `GoodsAttachmentBonuses_Test`, plus Buy/Trade cases
