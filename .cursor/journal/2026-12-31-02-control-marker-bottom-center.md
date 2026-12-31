# Control marker: bottom-left → bottom-center

Last session: player-decks game option. Unrelated.

User: "Control markers on all cards should be displayed bottom center vice bottom left."

## What they mean

`.dt-card-player-color` — the colored controller chip. Code comments and the 2026-12-18 outfit note already call this the "control marker". It is currently `left: 0; bottom: -2px`.

This is **not** `.dt-card-control` (the CP number badge). That one lives mid-left on deeds and under influence on dudes/goods. Moving those to bottom center would collide with upkeep/production and hide printed cost/production art.

## Plan

- Board chip (Dude / Deed / Outfit): `left: 50%; transform: translateX(-50%)` so it stays centered regardless of 14px content + 2px border (content-box → 18px outer).
- Shootout panel override currently resets `left: 0`. Must also center, and keep the smaller 11px chip.
- Goods never get this chip (attachments). User said "all cards" meaning every surface that already paints the marker.
- Comments in CSS + `createControlMarkerHtml` JSDoc still say bottom-left — update so the next session doesn't "restore" the old position.

WHY transform rather than `margin-left: -9px`: shootout chip is 11px, board is 14px; translateX tracks both without two magic offsets.

No PHP. Skip the full regression suite unless JS logic changes — CSS-only.

## Shipped

- `.dt-card-player-color`: `left: 50%; transform: translateX(-50%)` (was `left: 0`)
- Shootout override: same center, kept 11px chip / `bottom: -1px`
- JSDoc on `createControlMarkerHtml` now says bottom-center

## Visual check

Local harness with real card JPGs (Allie, Nickel Night Inn, Sloane Gang) + `doomtown.css`. getBoundingClientRect: dude/deed/outfit/shootout `dx=0` vs host center. Gap from marker right edge to upkeep/production left edge was 16px on 100px cards — no overlap. Booted dude: chip rides the card's local bottom, which after `rotate(90deg)` sits on the visual left edge, still centered on that edge. AABB-center tests lie for rotated cards; offsetLeft also lies because it ignores transform.

Could not shrink the IDE browser below 980px, so the 84px mobile card size was not live-rendered. Percent centering does not depend on card width.

## Session end

Markers are bottom-center on every surface that already painted them. Goods still have no controller chip (host dude carries it). Live Studio table still needs a refresh after deploy to see it on the real board.
