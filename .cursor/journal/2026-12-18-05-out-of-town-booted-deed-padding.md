# Out-of-town booted deed left-edge padding

## Context
A booted deed on the far left of `.out-of-town-deeds` (e.g. Clanton Ranch `_24114`) overhung past the `8px` left padding and clipped across the dashed border.

## Decision (WHY)
- Added `.out-of-town-deeds > .dt-location-stack:has(> .dt-location-anchor.dt-booted)` with `margin-inline: calc((var(--dt-card-height, 140px) - var(--dt-card-width, 100px)) / 2)` in `doomtown.css`.
- **Why `margin-inline` on the booted stack instead of increasing `padding-left` on `.out-of-town-deeds`**: Matches the existing Town Square (`.town-square-cards`) and shootout posse booted-footprint pattern. Unbooted deeds keep their flush `8px` inset, booted deeds shift by the exact `(height - width) / 2` overhang (`20px` desktop, `17px` mobile) so their rotated left edge sits `8px` inside the border, and adjacent out-of-town deeds keep the `8px` gap without overlapping.
