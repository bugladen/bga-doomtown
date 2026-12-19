# Generalized Badge Value-Change Pulse

## What changed
- `doomtown.css`:
  - Added `.dt-badge-pop` sharing the existing `dt-shootout-bullet-type-pop` 0.55s scale-pop keyframes (`1 → 1.55 → 1`).
  - Added `.dt-card-wanted-gr.dt-badge-pop` with `@keyframes dt-wanted-gr-pop` preserving `translateY(-50%)` so pulsing the bounty GR icon doesn't shift it vertically.
- `modules/js/Utilities.js`:
  - Added `pulseBadge(badge, onDone)`, `pulseDudeStatBadge(dudeId, childSelector)`, and `pulseDeedStatBadge(deedId, childSelector)`.
  - Extended `updateDudeInPlayStats(dude, { pulseChanged })` and `updateDeedInPlayStats(deed, { pulseChanged })` to diff previous `cardProperties` against the merged update and pulse only the specific stat badge(s) whose value actually changed (bullets/shooter, influence/usesBulletsForControl, control, upkeep, bounty > 0 on Dudes; control, production on Deeds).
- `modules/js/Notifications.js`:
  - Enabled `{ pulseChanged: true }` across `dudeControlChanged`, `dudeInfluenceChanged`, `dudeBountyChanged`, `dudeBulletsForControlChanged`, `deedControlPointsChanged`, `deedProductionChanged`, `attachGoods`, `attachSpell`, and `tradeGoods`.
  - In `notif_dudeBountyChanged`, also re-pulses the Shootout panel `.dt-card-wanted-gr` badge after `showShootoutPanel()` rebuilds the panel.
  - In `notif_handCostsChanged`, tracks changed `effectiveCost` card IDs and pulses `.dt-hand-cost-overlay` after `syncHandCostOverlays()`.
  - Bumped queue durations for `deedControlPointsChanged`, `deedProductionChanged`, `dudeControlChanged`, `dudeInfluenceChanged`, and `dudeBountyChanged` from `500` → `650` ms to match `dudeBulletsChanged` (`0.55s` animation).

## WHY
- Diffing inside `updateDudeInPlayStats` / `updateDeedInPlayStats` via `{ pulseChanged: true }` ensures badges only pulse when their displayed value actually changes (avoiding noisy pops on no-op repaints or unrelated stats when attaching Goods/Spells), while keeping `moveDude` / initial mounts quiet.
- Keeping `dt-shootout-bullet-type-pop` intact preserves existing Shootout panel pulse-then-swap behavior (`Dave _24086`, `Jacqueline _24103`, `Charlie's Place _24116`).
