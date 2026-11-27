# Shootout panel: booted dude gap

## Ask

Booted cards in the shootout panel need a bit more gap from other cards.

## Cause

Same as town-square (`2026-11-27-08`): `.dt-shootout-dude-booted .dt-shootout-dude-art` is `rotate(90deg)` only. Flex item stays 78px wide; visual AABB is 110px. Posse `gap: 8px` gets eaten — neighbors crowd into the sideways card.

## Fix

```css
.dt-shootout-dude.dt-shootout-dude-booted {
    margin-inline: calc((110px - 78px) / 2); /* 16px each side */
}
```

WHY margin not width / gap bump: changing art width before rotate stretches the face; bumping posse gap for everyone wastes space when nobody is booted. Margin expands the flex footprint to match rotated AABB so the existing 8px gap is real again. Hardcoded 78/110 (not `--dt-card-*`) because the panel deliberately uses a smaller card size than the board.

Overrides the base `.dt-shootout-dude { margin-left: 6px }` chip overhang on booted items — 16px start > 6px, fine for rotated art.

## If still tight

Could nudge to `(110 - 78) / 2 + 2` or bump posse gap 8→10; start with AABB-only since that was the real bug.
