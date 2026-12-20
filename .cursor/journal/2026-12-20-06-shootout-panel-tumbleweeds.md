# Shootout panel background tumbleweeds

## What changed

1. `doomtown.css`:
   - Added `position: relative; isolation: isolate;` on `.dt-shootout-panel` and a `.dt-shootout-content` wrapper (`position: relative; z-index: 1;`).
   - Added `.dt-shootout-tumbleweeds` (`position: absolute; inset: 0; z-index: 0; overflow: hidden; border-radius: inherit; pointer-events: none; opacity: 0.25;`), hidden only when `.dt-shootout-panel-collapsed`.
   - Added three stacked GPU-accelerated CSS animations: horizontal left-to-right crossing with slight vertical drift (`dt-tumbleweed-cross`), gentle wind-hop bounce (`dt-tumbleweed-hop`), and continuous clockwise rolling (`dt-tumbleweed-spin`).
2. `modules/js/Setup.js`:
   - Changed `showShootoutPanel()` to keep `.dt-shootout-panel` and `.dt-shootout-tumbleweeds` mounted across panel rebuilds and only replace `.dt-shootout-content.innerHTML`.
   - Added `startShootoutTumbleweeds()`, `stopShootoutTumbleweeds()`, `spawnShootoutTumbleweed()`, and `buildTumbleweedSvg()` (3 inline SVG tangled desert tumbleweed variants).
   - Wired start/stop into `showShootoutPanel()`, `setShootoutPanelCollapsed()`, and `hideShootoutPanel()`.

## WHY these choices

- **Preserve `.dt-shootout-panel` + `.dt-shootout-tumbleweeds` across `showShootoutPanel()` rebuilds**: `showShootoutPanel()` runs on every posse join, shooter pick, bounty update, and shootout substate transition. Previously it replaced `overlay.innerHTML` wholesale; doing that with animated background nodes would wipe or restart CSS animations mid-flight. Replacing only `.dt-shootout-content.innerHTML` keeps tumbleweeds rolling smoothly without interruption.
- **Clip on `.dt-shootout-tumbleweeds` (`overflow: hidden; border-radius: inherit`) instead of `.dt-shootout-panel`**: keeps tumbleweeds cleanly bounded inside the rounded panel edges without risking clipping any shootout card badges, selection outlines, or splayed attachments near the panel perimeter.
- **`opacity: 0.25` on the container layer**: guarantees exact 25% opacity even if two tumbleweeds briefly overlap, rather than stacking to ~44% opacity.
- **Circumference-matched roll speed**: `spinSec = (π * size * durationSec) / distance` (with small ±12% wind-slip variation) makes larger and smaller tumbleweeds roll at physically plausible speeds instead of visibly sliding.
- **One at a time + post-exit timer**: next tumbleweed delay (`6–15s`) only begins inside `cleanup()` once the prior tumbleweed's `dt-tumbleweed-cross` animation finishes (guarded with a `finished` flag + fallback timer, and gated on `_shootoutTumbleweedsRunning` so collapse/hide never chains a new spawn).
