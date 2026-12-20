# Call Out Select Leader: unsplay dude on confirm

## What & WHY
In `highNoonCallOutSelectLeader`, clicking a Dude with attached goods/spells triggers `bindGoodsStackSplay` (capture phase), fanning out their `.dt-goods-stack`. When confirming that leader to transition into `highNoonCallOutSelectMark`, the next pick is another Dude at the **same location**, so the open goods fan obscured the mark candidates.

- Added `closeGoodsStackSplay(stack)` in `modules/js/Utilities.js` (mirrors `openGoodsStackSplay`, removes `.dt-goods-stack-splayed`, and calls `refreshLocationStackMetrics` or `refreshGoodsStackMetrics` so the location layout re-tightens).
- Called `closeGoodsStackSplay` on the selected leader's `.dt-goods-stack` inside `onSelectCallOutLeader()` in `modules/js/PlayerActions.js`.

## Deliberate
- Collapse only the dude's `.dt-goods-stack`, **not** the parent `.dt-location-stack` (unlike `onSelectMoveDude`), because the player still needs to see and pick the mark at that same location.
- Collapse on Confirm (`onSelectCallOutLeader`), not on click-select, matching `onSelectMoveDude`.
