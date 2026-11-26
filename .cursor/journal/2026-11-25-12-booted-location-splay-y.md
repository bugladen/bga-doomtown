# Booted location: −10px Y while splayed

## Ask

When a location is booted, decrease y by 10px — only while the location stack is splayed.

## What

CSS in `doomtown.css`:

```css
.dt-location-stack.dt-location-stack-splayed > .dt-location-anchor.dt-booted {
    transform: translateY(-10px) rotate(90deg);
}
```

Overrides the plain `rotate(90deg)` on `.dt-card.dt-booted:not(.dt-location-occupant)` only when the stack has `dt-location-stack-splayed`. Collapsed tuck keeps the un-nudged boot transform.

## WHY

Sideways Outfit/deed sits a bit low relative to the open fan. Nudging the anchor up while open keeps the collapsed peek layout alone (no layout shift when tucked). `translateY` before `rotate` so the 10px is screen-space up, not local axes after rotation.

## Ambiguity

Interpreted as the **location anchor** moving, not booted occupants' `top`. If the ask was actually "booted dudes at a splayed location get `top: 18px`", swap to that.
