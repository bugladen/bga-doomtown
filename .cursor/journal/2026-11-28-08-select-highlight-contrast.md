# Selectable card highlight contrast

## Ask

Card selection highlight is yellowish and blends into the parchment map background.

## Cause

Available-target cues used pale gold / brass (`#e6c36a`, `#c9a227`, `#ffe566`) on a warm sand map (`--sand-pale` / `background.jpg`). Hue + value too close → glow disappears.

Chosen/selected was already orange `#e07028`, which reads fine — problem was the *available* state.

## Fix

Shared tokens on `:root`:

- `--dt-select-available: #1ec8e6` (cool cyan) — clickable targets
- `--dt-select-available-hot: #5ad8f0` — hover
- `--dt-select-chosen: #e07028` — picked (unchanged)

Wired into move/actin pulse + keyframes, buy/learn/trade glows, callout/posse, shootout panel picks, buildable-hand outline, starting-hand selected glow.

WHY cyan over hotter gold / white: cool vs warm sand = max contrast without colliding with orange chosen, crimson Law Dogs mark, or red shootout-location seat. Dark rim under drop-shadows kept for edge definition.

## Alternatives considered

- Brighter gold only: still same hue family as map; would need huge brightness to read
- Pure white: readable but flat / less “active”
- Leave shootout/hand gold: inconsistent vocabulary; unified so players learn one cue

## Unfinished

None — CSS-only. Studio deploy needed to see on live table. If cyan feels too modern vs weird-west, tune the vars (not scattered hexes).
