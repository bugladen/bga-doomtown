# Draw Bonus button vanishes after rejected use + Deselect All

## Bug

`shootoutPrepareHand`: Select All → Use Draw Bonus (server correctly errors: too many discards) → Deselect All → **Use Draw Bonus disappears**.

## Cause

`onUseDrawBonus` set `_shootoutDrawBonusUsed = true` optimistically, then `performAction`. On UserException the flag stayed true. Deselect All → `refreshShootoutPrepareHandButtons` hid the button via `!this._shootoutDrawBonusUsed`.

WHY the optimistic flag existed: prevent double-submit while the ajax is in flight. Fine — just must roll back on reject.

## Fix

1. **PlayerActions.js** — keep optimistic hide + immediate refresh; `.catch()` resets `_shootoutDrawBonusUsed = false` and refreshes buttons.
2. **Setup.js** — also disable Use Draw Bonus when `selected.length > _shootoutDrawBonus` so Select All cannot even click into the error path (server still validates).

## Not covered

No PHP change; no new regression suite (client-only). Studio play to confirm: over-select → button grey; reject still restores button if somehow fired.
