# Selected card aura → yellow

## Ask
Selected-card aura too subtle; make selected color yellow.

## Context
Nov 28 (`2026-11-28-08-select-highlight-contrast.md`) switched *available* from brass/gold → cyan because gold vanished into parchment. Left `--dt-select-chosen` as orange `#e07028` ("reads fine"). User now says chosen is still too subtle.

## Fix
`--dt-select-chosen: #ffe600` (vivid traffic yellow) + matched hardcoded glow rgba / `#fff44d` highlight drops across move/actin/buy/learn/trade/callout/posse/shootout/hand-staged/starting-hand/upkeep.

WHY bright yellow not muted gold: same parchment problem as before — `#e6c36a`-family blends. High-sat `#ffe600` stays distinct from cyan available, white context, crimson Law Dogs mark.

## Do not "fix" back to orange
Orange was deliberate for contrast vs gold available; available is now cyan so chosen can be yellow without colliding.
