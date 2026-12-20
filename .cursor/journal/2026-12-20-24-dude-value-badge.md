# Dude Value badge (`.dt-card-value`)

## What & WHY
Added a stylized round value badge on in-play Dudes (both board seats and shootout panel) to the right of `.dt-card-bullets`, showing the suit glyph in its suit color (`♠`/`♣` dark `#1a1208`, `♥`/`♦` crimson `#b81d13`) and the numeric value (`modifiedValue ?? rank`) on a light parchment radial-gradient round pill (`border-radius: 999px`).

- **WHY numeric value (not A/J/Q/K):** User requested "the value number", and in Doomtown modified values can exceed 13 (e.g. Cattle Market / La Quema `+3`), matching `appendValueRows` in Tippy.
- **WHY `min-width` + `border-radius: 999px`:** Single-digit values stay circular while two-digit values (`10`–`16`) expand smoothly into a rounded pill without clipping.
- **WHY pulse in both `notif_cardValueChanged` and `updateDudeInPlayStats`:** `notif_cardValueChanged` only merges `value`/`modifiedValue` (preserving other stat deltas for subsequent `attachGoods`/`tradeGoods` pulses) and immediately repaints + pulses `.dt-card-value` (with queue duration bumped to 650 ms per `badge-value-pulse.mdc`). `updateDudeInPlayStats` also checks `modifiedValue ?? rank` so any direct stat-update notif pulses too without double-pulsing.
- **Gotcha (all 3 Dude badge render sites):** Initial board card creation (`Utilities.js` `createCardHtml`), initial Shootout panel creation (`Setup.js` `renderShootoutPosse`), and stat repaints (`Utilities.js` `paintDudeStatBadges`) all assemble Dude badges separately — all 3 must include `createDudeValueBadgeHtml`.
