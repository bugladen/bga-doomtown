# Booted card: selection glow stays upright

## Ask
Drop shadow / selection aura does not rotate with a booted card (screenshot: Thunder Boy Nabbe landscape, pale portrait rectangle left behind).

## Cause
Board selection cues (`outline` + soft `box-shadow`) live on `.dt-card`, which is also the element that gets `transform: rotate(90deg)` for boot. CSS UI leaves **transform × outline rendering undefined** — Chromium paints the outline (and the glow reads with it) against the pre-transform border box, so you get an upright card-shaped pale ghost under the sideways art.

Resting face shadow (`.dt-card-face { box-shadow: 0 3px 8px … }`) is already on the child and rotates with the parent — not the bug.

## Fix
1. **Board cards** — Move outline + selection `box-shadow` from `.dt-card.dt-*` onto `.dt-card.dt-* > .dt-card-face`. Cursor stays on the card. Seats/stacks keep host outline (no boot rotate).
2. **Shootout panel** — Replaced art `outline` with `filter: drop-shadow` on `.dt-shootout-dude` (parent of rotating `.dt-shootout-dude-art`). Same WHY; outline was on the transformed node.

Left alone: buy-goods / learn / trade `filter: drop-shadow` on `.dt-card` (already alpha-correct); resting `.dt-card-face` brown shadow (child of rotate host — already fine).

## Why not filter:drop-shadow for all board selection
Move/actin/callout share outline + colored box-shadow language (cyan pulse, yellow chosen, white context). Retargeting to the face keeps that look; a full drop-shadow rewrite would be a bigger visual change for the same WHY. Panel picks already leaned on a hard rim; drop-shadow there matches buy-goods and avoids an HTML wrapper.
