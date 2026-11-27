# Shootout Wanted / bounty strip position

## Ask

Bounty token on dudes in the shootout panel is positioned incorrectly.

## Cause

Law Dogs commit (`c3c99cc`) put board `.dt-card-wanted` at `top: 75px` on 140px cards (mid-portrait — where the strip belongs) but the shootout override was `top: 2px` / `height: 16px` on 78×110 art. That parked the WANTED strip on the value box at the top of the face instead of the same relative spot as the board.

Same day-one typo in the mobile media query (`.dt-card-wanted { top: 3px }`) — board-only on narrow viewports; shootout selector beats it on specificity so not fixed here.

## Fix

Scale board coords onto shootout art:

- `top: 59px` ← `75 * 110/140`
- `height: 20px` ← `25 * 110/140`
- GR chip stays ~14px (`18 * 78/100`)

WHY scale from board instead of inventing a new top/anchor: board placement is the accepted Wanted look; shootout is just a smaller card with the same overlay HTML (`createDudeWantedBadgeHtml`). Hardcoded px (not CSS vars) because panel card size is intentionally fixed at 78×110, not `--dt-card-*`.

## Not changed

Mobile board `top: 3px` still wrong relative to desktop 75px — separate follow-up if it bites. Dead `.dt-shootout-dude-bounty` text rule unused (panel uses the strip, not a text label).

## Follow-up: z-index under shooter / control

User: bounty token must sit under shooter token and control token.

**Was:** `.dt-card-wanted { z-index: 3 }` above `.dt-shootout-shooter-badge` / `.dt-card-player-color` / `.dt-card-control` (all 2).
**Now:** Wanted at `z-index: 1` so the wide strip loses to six-gun + color/CP chips on overlap. Board + shootout share the base rule.
