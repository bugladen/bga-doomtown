# Badge pulse: diff `modified*` stats, not printed base stats

## Bug

When a dude's influence changed (e.g. Yan Li's Tailoring `_24112`, Mayor's Office `_24105`, Fancy New Hat, etc.), the `.dt-card-influence` badge did not pulse.

## Root Cause

`updateDudeInPlayStats` and `updateDeedInPlayStats` in `modules/js/Utilities.js` diffed the printed base properties (`prev.influence` vs `merged.influence`, `bullets`, `control`, `upkeep`, `production`) instead of the displayed `modified*` properties (`modifiedInfluence`, `modifiedBullets`, `modifiedControl`, `modifiedUpkeep`, `modifiedProduction`). Since printed base stats never change during play, the diff was always equal and `pulseDudeStatBadge` / `pulseDeedStatBadge` never fired.

Also `prev.usesBulletsForControl` was a nonexistent property name; the actual check is `this.isDudeUsingBulletsForDeedControl(card)`.

## Fix

Updated `updateDudeInPlayStats` and `updateDeedInPlayStats` in `modules/js/Utilities.js` to diff the exact values rendered by the badge helpers (`modifiedBullets ?? bullets`, `modifiedInfluence ?? influence` + `isDudeUsingBulletsForDeedControl`, `modifiedControl ?? control`, `modifiedUpkeep ?? upkeep`, `modifiedProduction ?? production`).
