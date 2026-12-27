# Dude value badge: rank over suit

Last work was Create Good skill for Bowie. This is a small UI change: the in-play Dude value badge currently reads horizontally (`♠5`) while every printed Doomtown card stacks rank on top of suit.

## Decision

Keep showing `modifiedValue ?? rank` as a number (journal 2026-12-20-24: modified values go past 13, so A/J/Q/K would lie after Cattle Market / Kung Fu). Only restack: number on top, suit underneath.

Keep the parchment pill. In-play faces already show the printed corner; without a background the live value would collide with the art.

HTML order must flip in `createDudeValueBadgeHtml` — CSS `column` on the old suit-then-number markup would put suit on top.

Fixed `height` becomes `min-height` so the stack can grow. Shootout / mobile overrides that set height must follow, or they will squash the column.

## Collision watch

Desktop influence sits at `top: 44px`. A taller value badge starting at ~5px must stay above that. Shootout influence is at 34px; mobile at 30px. Keep the stack tight (small font, tight line-height, little padding).

## Shipped

- `createDudeValueBadgeHtml`: number span first, then suit span
- `.dt-card-value`: `flex-direction: column`, `min-height` instead of fixed height
- Shootout + mobile overrides follow `min-height`

Previewed board 100×140, shootout 78×110, and forced mobile 84×118 with 7♠ / 3♥ / 10♠ / 16♦. Gap to influence: 11px desktop, 6px shootout, ~4px mobile. Two-digit values widen the capsule slightly. Still showing numeric modifiedValue, not A/J/Q/K.

Deleted the temp `misc/_badge_preview.html` after screenshots. No PHP, so no regression suite. Could not open a live Studio table; preview was the stand-in.

## Suit size vs rank (follow-up)

User: suits should be a proportional size to the rank. After the vertical restack, suit was `0.92em` / `line-height: 0.9`, so it already sat smaller than the number. Canvas ink at 12px sans-serif: digit height 9 vs ♠ height 7. Same CSS font-size would still look undersized.

Tried `1.3em` first: canvas ink went 10 vs rank 9, and the zoomed badge looked chunky. Settled on `1.25em` — ink height matches the digit (9 vs 9 at 12px). `1.2em` still left suits a pixel short. Kept `em` so shootout (9px) and mobile (8px) stay proportional when rank font shrinks. Did not switch to SVG suits — extra assets for a badge that already uses Unicode.

Watch badge height vs influence again after the bump.

Verified 1.25em: board gap to influence 7px, shootout 4.8px, mobile 3.8px. All four suits. Two-digit ranks still widen the capsule. Preview file deleted again. Live BGA font may differ slightly from preview `sans-serif`; `em` keeps the ratio if rank size changes.
