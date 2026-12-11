# Use Draw Bonus button shows max count

Shootout prepare-hand button is now "Use Draw Bonus (N)" where N = `_shootoutDrawBonus` (max cards discardable). Done in `Setup.js` `refreshShootoutPrepareHandButtons`.

WHY: player reminder of the limit; button is already disabled when selection > N but the number wasn't visible. Used the same `.replace('${max}', ...)` pattern as "Confirm Hand (${selected}/5)" so the string stays a single `_()` translatable. Client-only, no PHP change, so no regression suite touched (tests harness is PHP only). Syntax-checked with `node --check`.
