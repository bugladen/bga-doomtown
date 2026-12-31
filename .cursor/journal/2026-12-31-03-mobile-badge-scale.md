# Mobile board badges undersized vs card scale

Last session: control marker moved to bottom-center. Unrelated.

User first: "On mobile the bullet seems displayed smaller compared to the desktop." Screenshot is an in-play Dude (cream table, gold card rim) with Stud badge showing 2, influence 3, control 0. The bullet reads smaller than the chips stacked under it.

Then: "Ensure the rank and suit are proportionally sized/placed on mobile as well." Same miss, value badge.

## Why the bullet was small

CSS, not a JS paint bug. Desktop card 100×140, bullets 44×44 / font 20. Mobile `@media (max-width: 740px)` shrinks the card to 84×118 (~0.84) but bullets to 30×30 / font 13 (~0.68). Influence/control stay 24px (~0.86 of 28). Shootout panel already scales bullets with the card: 34px on 78px art (0.77 of 44). Mobile board cards are *wider* than shootout art yet paint a *smaller* bullet.

Influence `top: 30px` on mobile was chosen to sit under a 30px bullet. Enlarging the bullet without moving the stack would overlap.

## Bullet shipped

Preview at 390px before the change: board bullets 30×30 / font 13, influence 24. Shootout on the same viewport was already 34px and looked right. After:

- `.dt-card-bullets` mobile: 37×37, font 17, line-height 39, left -8px (was 30 / 13 / inherited -10)
- bonus font 14 (was 13, same as regular — +1 needed room)
- influence top 37, dude/goods control top 61

Desktop 1196px still 44 / 20 / -10. Shootout still 34 / 15 / -8 at 390px. +1 bonus readable.

WHY left -8 rather than leaving -10: 10px hang on an 84px card was leftover from the 30px badge; 8px matches the shootout hang and keeps the bullet from eating too far into the street gap.

Did not restyle mobile Wanted (`top: 3px` looks wrong vs desktop 75px) — user didn't mention it, and the preview had no Wanted strip. Flag if they notice it next.

The old 30px number was a squeeze-the-stack shortcut that ignored that the bullet art has transparent padding, so the *visible* bullet shrank more than the box. Matching card scale fixed it without touching JS.

## Rank / suit: same 0.67 shrink

Old mobile `.dt-card-value`: font 8px, min 14×22, padding 1px 2px. Desktop 12px / 18×28 / measured 20.7×32. Card only shrinks 0.84, so rank font was 0.67. Shootout value already ~proportional (9px on 78px art); on a 390px viewport the *shootout* pill was larger than the *board* one (15.5×25 vs 14.5×22) even though the panel card is smaller.

Close-up at 8px: club glyph rasterized tiny next to "11". Suit `1.25em` was already tuned so Unicode ink matches rank height at 12px; the problem was the whole badge being too small, not the em ratio.

`left: 20%` / `top: 3.6%` already scale with the card. Did not switch those to px.

## Rank / suit shipped

- mobile `.dt-card-value`: font 10px, min 15×24, padding 2px 2px 1px (was 8px / 14×22 / 1px 2px)
- suit still `1.25em` → 12.5px
- measured pill 16.6×27.5 vs desktop 20.7×32 (~0.80–0.86; content grows past min-height)
- gap to influence ~5px (desktop ~7px). Two-digit 11♣, 7♠, 5♥ all readable; club ink now matches the rank like desktop.
- Shootout override still wins on a narrow viewport (9px / 15.5×25.3). Desktop still 12px / 20.7×32.

IDE browser `innerWidth` lied (1010) while `outerWidth` 390 and `max-width: 740px` matched — trust card width 84 and the media query, not innerWidth.

CSS-only. Deleted `misc/_badge_preview.html`. Live Studio still needs a deploy/refresh. PHP on 8765 was already running; left it alone.
