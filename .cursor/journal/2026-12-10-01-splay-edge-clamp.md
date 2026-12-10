# Splay edge clamp

## Ask
Dudes splayed at a location near the left/right screen edge were partly off-screen.

## What / WHY
Client only (`Utilities.js`). The fan was always centered on the location stack (`--splay-x` offsets from -total/2). Added `getSplayEdgeShift(stack, total)`: measures stack's viewport rect, returns a px shift (layout px, divided by ancestor scale) that pulls the fan inside `SPLAY_EDGE_MARGIN` (8px). Baked into the `cursor` start in `refreshLocationStackMetrics` so every occupant's `--splay-x` carries the shift — no CSS change needed.

- Left edge wins if the fan is wider than the viewport (can't fit anyway).
- Location fans already include nested goods overhang in `total`, so nested goods stacks are NOT clamped separately (`!stack.closest('.dt-location-stack')` guard in `refreshGoodsStackMetrics`). Standalone goods stacks (e.g. Town Square) are clamped by rect.
- Returns 0 when rect.width is 0 (hidden) so we don't clamp against a 0,0 rect.
- Measuring the stack itself, not occupants: the stack is in normal layout; occupants are absolute and animating, so their rects are unreliable mid-transition.
- `openLocationStackSplay` already remeasures before adding the splayed class, so the shift is fresh at open time. Added resize hook (`refreshSplayedStacksForViewport` from Setup resize listener) for open fans.

## Caveats
- Shift goes stale if layout of siblings changes while a fan is open (no ResizeObserver). Re-measures on next toggle/goods toggle/move refresh/resize.
- Not browser-tested (node --check only). No PHP changed, so no regression suite additions.
