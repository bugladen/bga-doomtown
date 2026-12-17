# Deed boot/unboot snapped (no rotate animation)

## Ask
Smooth motion when a card boots — and same for unboot. User clarified it was a **deed** (B&B Attorneys / location anchor context).

## Cause
`.dt-card` already has `transition: transform 0.5s ease` and notify toggles `dt-booted`. Occupants (location/goods) redefine `transition` and **include** transform, so Dude-on-street peeks animated fine.

Deeds (and Outfit) are `.dt-location-anchor`. That rule had:

```css
transition: opacity 0.25s ease;
```

Higher specificity than `.dt-card` → **replaced** the whole `transition` shorthand. Rotate still applied; it just never tweened. Unboot same path.

Goods anchors (Dude hosts) had the identical opacity-only override — same snap for free-standing Dude boot even when not an occupant.

## Fix
Include transform on both anchor rules:

```css
transition: opacity 0.25s ease, transform 0.5s ease;
```

No JS change — `notif_cardBooted` / `notif_cardUnbooted` were already correct. Notify duration 600ms already matches the 0.5s CSS.

## Do not "fix" by moving rotate off the card
Selection-glow work (2026-12-13-04) keeps outline on `.dt-card-face` so it rotates with boot. Keep rotate on the card/anchor host.
