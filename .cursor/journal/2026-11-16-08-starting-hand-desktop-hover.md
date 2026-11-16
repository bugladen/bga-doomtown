# Starting-hand desktop hover (fan + Tippy)

## WHY

Choose-starting-dudes desktop hover looked broken again: cards either didn’t lift or jumped so hard hover couldn’t stick, and Tippy often never bound.

## Root causes

1. **Fan transform fight** — Studio `HandStock` 1.x sets fan via CSS vars (`--bga-cards_hand-stock-card-y` / `-a`). Our `:hover` replaced `transform` with bare `translateY(...)`, dropping rotation. The card jumped upright, left the cursor, and hover looked dead.
2. **Selected class is on the front face** — lift/glow must target the card via `:has(.bga-cards_selected-card)`, not `.bga-cards_selected-card` as if it were the card root.
3. **Tippy rAF** — `createCardElement` only mounts the node on `document.body` during `setupFrontDiv`, then `removeChild`s it. A `requestAnimationFrame` tippy attach ran after detach → `getElementById` missed → no tooltip.

## Fix

- Compose hover/selected transforms with the HandStock fan vars (keep angle, nudge up).
- Attach Tippy synchronously in `setupHandCardFront` (while the node is still in the document).

## Selected cards still no hover (follow-up)

- Selected sat at `z-index: 40` under later fan neighbors → could not re-hover / Tippy.
- Tippy `hideOnClick` default dismissed the tooltip on select and never re-fired mouseenter.
- Fix: selected `z-index: 70`, `hideOnClick: false`, Tippy on card root not front face.
