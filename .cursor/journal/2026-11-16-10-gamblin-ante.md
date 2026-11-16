# Gamblin' state: ante + gambling hand

## WHY

Day 1 needs the DT2e Gamblin' phase: everyone antes 1 Ghost Rock into a shared pot, then draws a five-card Lowball hand kept separate from the play hand. The pot size must survive refresh / reconnect, so it lives in global `ANTE`.

## What landed

- State `GAMBLIN` (`multipleactiveplayer`) after `NEW_DAY`
- On enter (`stGamblin`): reset `ANTE` to 0, deduct 1 GR per player (borrow to negative if broke), notify `ante`, draw into `GamblingHand-{id}`, notify private `gamblingHand`, then multiactive
- Client: Town Square ante pot icon, GR fly animation from player panel → pot, Lowball hand row above play hand
- Placeholder `actConfirmGamblin` until reveal / compare / Upkeep

## Not yet

- Lowball reveal / hand-rank compare / Winner takes pot
- Cheatin' Resolution window
- Upkeep repay-of-borrowed-ante
